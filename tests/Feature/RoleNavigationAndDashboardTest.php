<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Memo;
use App\Models\ModuleUser;
use App\Models\User;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleNavigationAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function grantModules(User $user, array $modules): void
    {
        foreach ($modules as $module) {
            ModuleUser::updateOrCreate(
                ['user_id' => $user->id, 'module' => $module],
                ['can_view' => true]
            );
        }
    }

    public function test_admin_and_user_see_different_sidebar_menus(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantModules($staff, ['leave', 'claim', 'memo']);

        // Admin sidebar: tidak melihat "Cuti Saya" atau "Tuntutan Saya", melihat menu Pentadbiran
        $adminResponse = $this->actingAs($admin)->get(route('dashboard'));
        $adminResponse->assertOk();
        $adminResponse->assertDontSee('Cuti Saya');
        $adminResponse->assertDontSee('Tuntutan Saya');
        $adminResponse->assertSee('Pentadbiran');
        $adminResponse->assertSee('Kelulusan Cuti');
        $adminResponse->assertSee('Kelulusan Tuntutan');
        $adminResponse->assertSee('Urus Memo');
        $adminResponse->assertSee('Baki Cuti');
        $adminResponse->assertSee('Pengguna');
        $adminResponse->assertSee('Akses Modul');

        // User sidebar: melihat "Saya" (Cuti Saya, Tuntutan Saya), "Kerja" (Memo), tidak melihat Pentadbiran
        $staffResponse = $this->actingAs($staff)->get(route('dashboard'));
        $staffResponse->assertOk();
        $staffResponse->assertSee('Saya');
        $staffResponse->assertSee('Cuti Saya');
        $staffResponse->assertSee('Tuntutan Saya');
        $staffResponse->assertSee('Kerja');
        $staffResponse->assertSee('Memo');
        $staffResponse->assertDontSee('Pentadbiran');
        $staffResponse->assertDontSee('Kelulusan Cuti');
        $staffResponse->assertDontSee('Kelulusan Tuntutan');
        $staffResponse->assertDontSee('Urus Memo');
    }

    public function test_admin_is_redirected_from_personal_pages_and_user_gets_403_on_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantModules($staff, ['leave', 'claim', 'memo']);

        // Admin membuka halaman peribadi -> redirect ke halaman kelulusan sepadan
        $this->actingAs($admin)
            ->get(route('modules.leave'))
            ->assertRedirect(route('admin.leave-requests.index'))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->get(route('leave.create'))
            ->assertRedirect(route('admin.leave-requests.index'))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->get(route('modules.claim'))
            ->assertRedirect(route('admin.claims.index'))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->get(route('claims.create'))
            ->assertRedirect(route('admin.claims.index'))
            ->assertSessionHas('status');

        // User biasa dapat 403 pada semua halaman /admin/*
        $this->actingAs($staff)->get(route('admin.leave-requests.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.leave-balances.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.claims.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.memos.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.access.index'))->assertForbidden();

        // Admin boleh akses /admin/memos
        $this->actingAs($admin)->get(route('admin.memos.index'))->assertOk()->assertSee('Urus Memo');

        // User pada /memos tiada butang muat naik/edit/padam
        $this->actingAs($staff)
            ->get(route('modules.memo'))
            ->assertOk()
            ->assertDontSee(route('admin.memos.create'), false);
    }

    public function test_user_without_module_access_does_not_see_menu_and_gets_403(): void
    {
        $staff = User::factory()->create();
        $this->grantModules($staff, ['memo']);

        $response = $this->actingAs($staff)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee(route('modules.memo'), false);
        $response->assertDontSee(route('modules.project'), false);
        $response->assertDontSee(route('modules.documents'), false);

        $this->actingAs($staff)->get(route('modules.project'))->assertForbidden();
        $this->actingAs($staff)->get(route('modules.documents'))->assertForbidden();
        $this->actingAs($staff)->get(route('modules.helpdesk'))->assertForbidden();
        $this->actingAs($staff)->get(route('modules.calendar'))->assertForbidden();
    }

    public function test_admin_dashboard_shows_pending_counts_and_staff_on_leave_today(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['name' => 'Nurul Huda']);
        $al = LeaveType::where('code', 'AL')->firstOrFail();

        // 2 cuti pending
        LeaveRequest::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'days' => 2,
            'reason' => 'Cuti 1',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
        LeaveRequest::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'days' => 1,
            'reason' => 'Cuti 2',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        // 1 cuti diluluskan meliputi hari ini
        LeaveRequest::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'days' => 3,
            'reason' => 'Bercuti hari ini',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        // 1 tuntutan pending
        Claim::create([
            'user_id' => $staff->id,
            'title' => 'Tuntutan Perjalanan',
            'claim_date' => now()->toDateString(),
            'total_amount' => '75.00',
            'status' => Claim::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.admin');
        $response->assertViewHas('pendingLeaveCount', 2);
        $response->assertViewHas('pendingClaimCount', 1);
        $response->assertSee('Menunggu Kelulusan');
        $response->assertSee('Staf Bercuti Hari Ini');
        $response->assertSee('Nurul Huda');
        $response->assertSee('Tuntutan Perjalanan');
        $response->assertDontSee('hari baki');
    }

    public function test_user_dashboard_shows_own_balances_requests_and_latest_memos(): void
    {
        $this->seed(LeaveTypeSeeder::class);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['name' => 'Farid Kamil']);
        $otherStaff = User::factory()->create(['name' => 'Orang Lain']);
        $this->grantModules($staff, ['leave', 'claim', 'memo']);

        $al = LeaveType::where('code', 'AL')->firstOrFail();

        LeaveBalance::create([
            'user_id' => $staff->id,
            'leave_type_id' => $al->id,
            'year' => now()->year,
            'entitled_days' => 18,
            'used_days' => 5,
        ]);

        LeaveBalance::create([
            'user_id' => $otherStaff->id,
            'leave_type_id' => $al->id,
            'year' => now()->year,
            'entitled_days' => 30,
            'used_days' => 0,
        ]);

        Claim::create([
            'user_id' => $staff->id,
            'title' => 'Tuntutan Milik Farid',
            'claim_date' => now()->toDateString(),
            'total_amount' => '45.00',
            'status' => Claim::STATUS_PENDING,
        ]);

        Claim::create([
            'user_id' => $otherStaff->id,
            'title' => 'Tuntutan Orang Lain',
            'claim_date' => now()->toDateString(),
            'total_amount' => '99.00',
            'status' => Claim::STATUS_PENDING,
        ]);

        Memo::create([
            'ref_no' => 'MEMO-DASH-01',
            'title' => 'Memo Rasmi Terkini',
            'memo_date' => now()->toDateString(),
            'category' => 'Umum',
            'file_path' => 'memos/sample.pdf',
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->actingAs($staff)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.user');
        $response->assertSee('Tuntutan Milik Farid');
        $response->assertDontSee('Tuntutan Orang Lain');
        $response->assertSee('Memo Rasmi Terkini');
        $response->assertSee('Tugasan Projek Saya');

        $balances = $response->viewData('balances');
        $alBalance = $balances->firstWhere('leave_type_id', $al->id);
        $this->assertSame(13, $alBalance->remainingDays());
    }

    public function test_labels_switch_between_malay_and_english_locales(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $this->grantModules($staff, ['leave', 'claim']);

        app()->setLocale('en');
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administration')
            ->assertSee('Leave Approvals')
            ->assertSee('Claim Approvals')
            ->assertSee('Manage Memos')
            ->assertSee('Pending Approvals');

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Me')
            ->assertSee('My Leave')
            ->assertSee('My Claims')
            ->assertSee('My Project Tasks');

        app()->setLocale('ms');
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pentadbiran')
            ->assertSee('Kelulusan Cuti')
            ->assertSee('Kelulusan Tuntutan')
            ->assertSee('Urus Memo');
    }
}
