<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\User;
use App\Notifications\ClaimDecidedNotification;
use App\Notifications\ClaimSubmittedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    /**
     * Create a new claim with items and notify active admins.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, array<string, UploadedFile|null>>  $itemFiles
     */
    public function createClaim(User $user, array $data, array $itemFiles = []): Claim
    {
        $claim = DB::transaction(function () use ($user, $data, $itemFiles): Claim {
            $items = $data['items'];
            $totalAmount = $this->sumAmounts($items);

            $claim = Claim::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'claim_date' => $data['claim_date'],
                'total_amount' => $totalAmount,
                'status' => Claim::STATUS_PENDING,
            ]);

            foreach ($items as $index => $itemData) {
                $uploadedFile = $itemFiles[$index]['receipt'] ?? null;
                $receiptPath = $uploadedFile instanceof UploadedFile
                    ? Storage::disk('local')->putFile('claim-receipts', $uploadedFile)
                    : null;

                $claim->items()->create([
                    'description' => $itemData['description'],
                    'amount' => round((float) $itemData['amount'], 2),
                    'receipt_path' => $receiptPath,
                ]);
            }

            return $claim;
        });

        $admins = User::query()
            ->where('is_admin', true)
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new ClaimSubmittedNotification($claim));
        }

        return $claim;
    }

    /**
     * Update a pending claim and recalculate total server-side.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string, array<string, UploadedFile|null>>  $itemFiles
     */
    public function updateClaim(Claim $claim, array $data, array $itemFiles = []): Claim
    {
        return DB::transaction(function () use ($claim, $data, $itemFiles): Claim {
            $claim->load('items');
            $existingItems = $claim->items->keyBy('id');
            $items = $data['items'];
            $totalAmount = $this->sumAmounts($items);
            $retainedPaths = [];

            $newRows = [];
            foreach ($items as $index => $itemData) {
                $existingId = isset($itemData['id']) ? (int) $itemData['id'] : null;
                $existingItem = $existingId ? $existingItems->get($existingId) : null;
                $receiptPath = $existingItem?->receipt_path;

                $uploadedFile = $itemFiles[$index]['receipt'] ?? null;
                if ($uploadedFile instanceof UploadedFile) {
                    if ($receiptPath) {
                        Storage::disk('local')->delete($receiptPath);
                    }
                    $receiptPath = Storage::disk('local')->putFile('claim-receipts', $uploadedFile);
                }

                if ($receiptPath) {
                    $retainedPaths[] = $receiptPath;
                }

                $newRows[] = [
                    'description' => $itemData['description'],
                    'amount' => round((float) $itemData['amount'], 2),
                    'receipt_path' => $receiptPath,
                ];
            }

            foreach ($existingItems as $oldItem) {
                if ($oldItem->receipt_path && ! in_array($oldItem->receipt_path, $retainedPaths, true)) {
                    Storage::disk('local')->delete($oldItem->receipt_path);
                }
            }

            $claim->items()->delete();
            $claim->items()->createMany($newRows);

            $claim->update([
                'title' => $data['title'],
                'claim_date' => $data['claim_date'],
                'total_amount' => $totalAmount,
            ]);

            return $claim->refresh();
        });
    }

    /**
     * Cancel and delete a pending claim along with its receipt files.
     */
    public function cancelClaim(Claim $claim): void
    {
        $claim->load('items');

        foreach ($claim->items as $item) {
            if ($item->receipt_path) {
                Storage::disk('local')->delete($item->receipt_path);
            }
        }

        $claim->delete();
    }

    /**
     * Approve or reject a pending claim and notify the claimant.
     */
    public function decide(Claim $claim, User $admin, string $status, ?string $remarks = null): Claim
    {
        $updated = DB::transaction(function () use ($claim, $admin, $status, $remarks): Claim {
            $lockedClaim = Claim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedClaim->isPending()) {
                throw ValidationException::withMessages([
                    'status' => 'Tuntutan ini telah diputuskan.',
                ]);
            }

            $lockedClaim->update([
                'status' => $status,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'admin_remarks' => $remarks,
            ]);

            return $lockedClaim->refresh();
        });

        $updated->user->notify(new ClaimDecidedNotification($updated));

        return $updated;
    }

    /**
     * Compute sum of item amounts rounded to 2 decimal places.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    private function sumAmounts(array $items): string
    {
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) ($item['amount'] ?? 0);
        }

        return number_format($total, 2, '.', '');
    }
}
