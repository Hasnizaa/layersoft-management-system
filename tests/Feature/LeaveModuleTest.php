<?php

namespace Tests\Feature;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\ModuleUser;
use App\Models\User;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Notifications\LeaveRequestSubmittedNotification;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LeaveModuleTest extends TestCase
{
    use RefreshDatabase;

    private function grantLeaveAccess(User $user): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => 'leave'],
            ['can_view' => true]
        );
    }

    public function test_apply_and_approve_leave_deducts_balance_and_sends_notifications(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantLeaveAccess($staff);

        $al = LeaveType::where('code', 'AL')->firstOrFail();

        // Isnin 2026-12-21 hingga Rabu 2026-12-23 = 3 hari bekerja
        $response = $this->actingAs($staff)->post(route('leave.store'), [
            'leave_type_id' => $al->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-23',
            'reason' => 'Urusan keluarga',
        ]);

        $response->assertRedirect(route('modules.leave'));

        $leaveRequest = LeaveRequest::firstOrFail();
        $this->assertSame(3, $leaveRequest->days);
        $this->assertSame(LeaveRequest::STATUS_PENDING, $leaveRequest->status);

        Notification::assertSentTo($admin, LeaveRequestSubmittedNotification::class);

        // Admin approves
        $this->actingAs($admin)
            ->patch(route('admin.leave-requests.approve', $leaveRequest), [
                'admin_remarks' => 'Diluluskan',
            ])
            ->assertRedirect(route('admin.leave-requests.index'));

        $leaveRequest->refresh();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leaveRequest->status);
        $this->assertSame('Diluluskan', $leaveRequest->admin_remarks);

        $balance = LeaveBalance::where('user_id', $staff->id)
            ->where('leave_type_id', $al->id)
            ->where('year', 2026)
            ->firstOrFail();

        $this->assertSame(3, $balance->used_days);
        $this->assertSame((int) config('leave.default_entitlements.AL') - 3, $balance->remainingDays());

        Notification::assertSentTo($staff, LeaveRequestDecidedNotification::class);
    }

    public function test_working_days_calculation_excludes_weekends(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $staff = User::factory()->create();
        $this->grantLeaveAccess($staff);
        $al = LeaveType::where('code', 'AL')->firstOrFail();

        // Jumaat 2026-12-18 hingga Isnin 2026-12-21 = 2 hari bekerja (Sabtu & Ahad ditolak)
        $this->actingAs($staff)->post(route('leave.store'), [
            'leave_type_id' => $al->id,
            'start_date' => '2026-12-18',
            'end_date' => '2026-12-21',
            'reason' => 'Cuti hujung minggu panjang',
        ])->assertRedirect(route('modules.leave'));

        $this->assertSame(2, LeaveRequest::firstOrFail()->days);
    }

    public function test_leave_request_is_rejected_when_balance_is_insufficient(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $staff = User::factory()->create();
        $this->grantLeaveAccess($staff);
        $al = LeaveType::where('code', 'AL')->firstOrFail();

        LeaveBalance::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'year' => 2026,
            'entitled_days' => 2,
            'used_days' => 1,
        ]);

        // Mohon 3 hari bekerja sedangkan baki hanya 1 hari
        $this->actingAs($staff)
            ->from(route('leave.create'))
            ->post(route('leave.store'), [
                'leave_type_id' => $al->id,
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-23',
                'reason' => 'Cuti panjang',
            ])
            ->assertSessionHasErrors('leave_type_id');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_mc_requires_attachment(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        Storage::fake('local');

        $staff = User::factory()->create();
        $this->grantLeaveAccess($staff);
        $mc = LeaveType::where('code', 'MC')->firstOrFail();

        $this->actingAs($staff)
            ->post(route('leave.store'), [
                'leave_type_id' => $mc->id,
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-21',
                'reason' => 'Demam',
            ])
            ->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('leave_requests', 0);

        $file = UploadedFile::fake()->create('mc.pdf', 100, 'application/pdf');
        $this->actingAs($staff)
            ->post(route('leave.store'), [
                'leave_type_id' => $mc->id,
                'start_date' => '2026-12-21',
                'end_date' => '2026-12-21',
                'reason' => 'Demam',
                'attachment' => $file,
            ])
            ->assertRedirect(route('modules.leave'));

        $request = LeaveRequest::firstOrFail();
        $this->assertNotNull($request->attachment_path);
        Storage::disk('local')->assertExists($request->attachment_path);
    }

    public function test_regular_user_cannot_approve_or_access_other_users_leave_or_notifications(): void
    {
        $this->seed(LeaveTypeSeeder::class);
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->grantLeaveAccess($owner);
        $this->grantLeaveAccess($otherUser);

        $mc = LeaveType::where('code', 'MC')->firstOrFail();

        $this->actingAs($owner)->post(route('leave.store'), [
            'leave_type_id' => $mc->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-21',
            'reason' => 'Sakit',
            'attachment' => UploadedFile::fake()->create('mc.pdf', 50, 'application/pdf'),
        ]);

        $leaveRequest = LeaveRequest::firstOrFail();

        // User biasa tidak boleh approve/reject (403)
        $this->actingAs($otherUser)
            ->patch(route('admin.leave-requests.approve', $leaveRequest))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->patch(route('admin.leave-requests.reject', $leaveRequest))
            ->assertForbidden();

        // User lain tidak boleh batal atau muat turun lampiran milik owner (403)
        $this->actingAs($otherUser)
            ->delete(route('leave.destroy', $leaveRequest))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->get(route('leave.attachment', $leaveRequest))
            ->assertForbidden();

        // Pemilik & admin boleh muat turun lampiran
        $this->actingAs($owner)->get(route('leave.attachment', $leaveRequest))->assertOk();
        $this->actingAs($admin)->get(route('leave.attachment', $leaveRequest))->assertOk();

        // Notifikasi database dihantar kepada admin; user lain tidak boleh tandakan dibaca
        $adminNotification = $admin->unreadNotifications()->firstOrFail();
        $this->actingAs($otherUser)
            ->post(route('notifications.read', $adminNotification->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('notifications.read', $adminNotification->id))
            ->assertRedirect(route('admin.leave-requests.index'));

        $this->assertNotNull($adminNotification->fresh()->read_at);
    }

    public function test_admin_can_update_leave_balances_and_owner_can_cancel_pending_request(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantLeaveAccess($staff);
        $al = LeaveType::where('code', 'AL')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.leave-balances.update'), [
                'year' => 2026,
                'balances' => [
                    $staff->id => [
                        $al->id => 20,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.leave-balances.index', ['year' => 2026]));

        $this->assertDatabaseHas('leave_balances', [
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'year' => 2026,
            'entitled_days' => 20,
        ]);

        // Mohon dan batal permohonan pending
        $this->actingAs($staff)->post(route('leave.store'), [
            'leave_type_id' => $al->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-21',
            'reason' => 'Hal peribadi',
        ]);

        $leaveRequest = LeaveRequest::firstOrFail();
        $this->actingAs($staff)
            ->delete(route('leave.destroy', $leaveRequest))
            ->assertRedirect(route('modules.leave'));

        $this->assertDatabaseMissing('leave_requests', ['id' => $leaveRequest->id]);
    }
}
