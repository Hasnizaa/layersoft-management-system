<?php

namespace Tests\Feature;

use App\Models\ModuleUser;
use App\Models\User;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LeaveTypeSeeder::class);
    }

    public function test_admin_primary_pages_render(): void
    {
        $admin = User::factory()->admin()->create();

        $routes = [
            'dashboard',
            'modules.calendar',
            'modules.memo',
            'modules.project',
            'modules.documents',
            'modules.helpdesk',
            'admin.users.index',
            'admin.users.create',
            'admin.access.index',
            'admin.leave-requests.index',
            'admin.claims.index',
            'admin.memos.index',
            'admin.memos.create',
            'admin.leave-balances.index',
            'admin.helpdesk.settings',
            'admin.mail-settings.index',
            'notifications.index',
            'settings.notifications.edit',
            'profile.edit',
        ];

        foreach ($routes as $name) {
            $this->actingAs($admin)
                ->get(route($name))
                ->assertOk("Admin GET {$name} did not return 200.");
        }
    }

    public function test_user_primary_pages_render(): void
    {
        $user = User::factory()->create();

        foreach (['leave', 'claim', 'memo', 'project', 'helpdesk', 'calendar', 'documents'] as $module) {
            ModuleUser::create(['user_id' => $user->id, 'module' => $module, 'can_view' => true]);
        }

        $routes = [
            'dashboard',
            'modules.leave',
            'leave.create',
            'modules.claim',
            'claims.create',
            'modules.memo',
            'modules.project',
            'modules.helpdesk',
            'modules.calendar',
            'modules.documents',
            'notifications.index',
            'settings.notifications.edit',
            'profile.edit',
        ];

        foreach ($routes as $name) {
            $this->actingAs($user)
                ->get(route($name))
                ->assertOk("User GET {$name} did not return 200.");
        }
    }

    public function test_public_support_pages_render(): void
    {
        $this->get(route('helpdesk.public.create'))->assertOk();
        $this->get(route('helpdesk.track.form'))->assertOk();
    }

    public function test_navigation_badges_are_computed_by_the_service(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $leaveType = \App\Models\LeaveType::query()->firstOrFail();

        \App\Models\LeaveRequest::create([
            'user_id' => $staff->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-22',
            'days' => 2,
            'reason' => 'Urusan keluarga',
            'status' => \App\Models\LeaveRequest::STATUS_PENDING,
        ]);

        \App\Models\Claim::create([
            'user_id' => $staff->id,
            'title' => 'Tuntutan Perjalanan',
            'claim_date' => now()->toDateString(),
            'total_amount' => '75.00',
            'status' => \App\Models\Claim::STATUS_PENDING,
        ]);

        $category = \App\Models\TicketCategory::create([
            'name_en' => 'General',
            'name_ms' => 'Umum',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        \App\Models\Ticket::create([
            'number' => 'TKT-UI-001',
            'token' => str_repeat('b', 48),
            'subject' => 'Cannot login',
            'description' => 'Help',
            'category_id' => $category->id,
            'requester_name' => 'Client Name',
            'requester_email' => 'client@example.test',
            'locale' => 'en',
            'status' => \App\Models\Ticket::STATUS_OPEN,
        ]);

        $items = collect(app(\App\Services\NavigationService::class)->forUser($admin))
            ->flatMap(fn (array $group): array => $group['items'])
            ->keyBy('key');

        $this->assertSame(1, $items['leave_approvals']['badge_count']);
        $this->assertSame(1, $items['claim_approvals']['badge_count']);
        $this->assertSame(1, $items['helpdesk']['badge_count']);
    }
}
