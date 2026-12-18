<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(private readonly UploadStorage $uploadStorage) {}

    /**
     * Calculate working days between two dates (excluding Saturday and Sunday).
     */
    public function calculateWorkingDays(Carbon $startDate, Carbon $endDate): int
    {
        $days = 0;
        $cursor = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        while ($cursor->lte($end)) {
            if (! $cursor->isWeekend()) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }

    /**
     * Ensure leave balance rows exist for a user in a given year.
     *
     * @return Collection<int, LeaveBalance>
     */
    public function ensureBalancesForUser(User $user, int $year): Collection
    {
        $defaults = config('leave.default_entitlements', []);
        $types = LeaveType::query()->orderBy('id')->get();

        foreach ($types as $type) {
            LeaveBalance::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'leave_type_id' => $type->id,
                    'year' => $year,
                ],
                [
                    'entitled_days' => (int) ($defaults[$type->code] ?? 0),
                    'used_days' => 0,
                ]
            );
        }

        return LeaveBalance::query()
            ->where('user_id', $user->id)
            ->where('year', $year)
            ->with('leaveType')
            ->orderBy('leave_type_id')
            ->get();
    }

    /**
     * Submit a new leave request and notify admins.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitRequest(User $user, array $data, ?UploadedFile $attachment = null): LeaveRequest
    {
        $startDate = Carbon::parse($data['start_date'])->startOfDay();
        $endDate = Carbon::parse($data['end_date'])->startOfDay();
        $workingDays = $this->calculateWorkingDays($startDate, $endDate);

        if ($workingDays <= 0) {
            throw ValidationException::withMessages([
                'end_date' => 'Tempoh yang dipilih tiada hari bekerja (Sabtu dan Ahad dikecualikan).',
            ]);
        }

        $leaveType = LeaveType::query()->findOrFail($data['leave_type_id']);
        $balances = $this->ensureBalancesForUser($user, $startDate->year);
        $balance = $balances->firstWhere('leave_type_id', $leaveType->id);

        if (! $balance || $balance->remainingDays() < $workingDays) {
            throw ValidationException::withMessages([
                'leave_type_id' => 'Baki cuti anda tidak mencukupi untuk tempoh ini.',
            ]);
        }

        $attachmentPath = $attachment
            ? $this->uploadStorage->store($attachment, 'leave-attachments')
            : null;

        $leaveRequest = LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'days' => $workingDays,
            'reason' => $data['reason'],
            'attachment_path' => $attachmentPath,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $admins = User::query()
            ->where('is_admin', true)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LeaveRequestSubmittedNotification($leaveRequest));
        }

        return $leaveRequest;
    }

    /**
     * Approve a pending leave request and deduct balance atomically.
     */
    public function approve(LeaveRequest $leaveRequest, User $admin, ?string $remarks = null): LeaveRequest
    {
        $updated = DB::transaction(function () use ($leaveRequest, $admin, $remarks): LeaveRequest {
            $lockedRequest = LeaveRequest::query()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan cuti ini telah diputuskan.',
                ]);
            }

            $year = $lockedRequest->start_date->year;
            $this->ensureBalancesForUser($lockedRequest->user, $year);

            $balance = LeaveBalance::query()
                ->where('user_id', $lockedRequest->user_id)
                ->where('leave_type_id', $lockedRequest->leave_type_id)
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            if ($balance->remainingDays() < $lockedRequest->days) {
                throw ValidationException::withMessages([
                    'status' => 'Baki cuti pemohon tidak mencukupi untuk diluluskan.',
                ]);
            }

            $balance->increment('used_days', $lockedRequest->days);

            $lockedRequest->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'admin_remarks' => $remarks,
            ]);

            return $lockedRequest->refresh();
        });

        $updated->user->notify(new LeaveRequestDecidedNotification($updated));

        return $updated;
    }

    /**
     * Reject a pending leave request.
     */
    public function reject(LeaveRequest $leaveRequest, User $admin, ?string $remarks = null): LeaveRequest
    {
        $updated = DB::transaction(function () use ($leaveRequest, $admin, $remarks): LeaveRequest {
            $lockedRequest = LeaveRequest::query()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan cuti ini telah diputuskan.',
                ]);
            }

            $lockedRequest->update([
                'status' => LeaveRequest::STATUS_REJECTED,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'admin_remarks' => $remarks,
            ]);

            return $lockedRequest->refresh();
        });

        $updated->user->notify(new LeaveRequestDecidedNotification($updated));

        return $updated;
    }

    /**
     * Cancel and remove a pending leave request along with its attachment.
     */
    public function cancel(LeaveRequest $leaveRequest): void
    {
        $this->uploadStorage->delete($leaveRequest->attachment_path);

        $leaveRequest->delete();
    }

    /**
     * Update entitled days for users in a given year.
     *
     * @param  array<int|string, array<int|string, int|string>>  $balances
     */
    public function updateEntitledBalances(int $year, array $balances): void
    {
        DB::transaction(function () use ($year, $balances): void {
            foreach ($balances as $userId => $typeEntitledMap) {
                foreach ($typeEntitledMap as $leaveTypeId => $entitledDays) {
                    LeaveBalance::updateOrCreate(
                        [
                            'user_id' => (int) $userId,
                            'leave_type_id' => (int) $leaveTypeId,
                            'year' => $year,
                        ],
                        [
                            'entitled_days' => (int) $entitledDays,
                        ]
                    );
                }
            }
        });
    }
}
