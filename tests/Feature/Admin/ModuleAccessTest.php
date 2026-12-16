<?php

namespace Tests\Feature\Admin;

use App\Models\ModuleUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_matrix_and_regular_user_gets_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.access.index'))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertDontSee($admin->email);

        $this->actingAs($staff)
            ->get(route('admin.access.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('admin.access.update'), [])
            ->assertForbidden();
    }

    public function test_saving_matrix_updates_module_user_records_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        $staffOne = User::factory()->create();
        $staffTwo = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.access.update'), [
                'permissions' => [
                    $staffOne->id => [
                        'leave' => '1',
                        'memo' => '1',
                    ],
                    $staffTwo->id => [
                        'documents' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.access.index'));

        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffOne->id,
            'module' => 'leave',
            'can_view' => true,
        ]);
        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffOne->id,
            'module' => 'memo',
            'can_view' => true,
        ]);
        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffOne->id,
            'module' => 'claim',
            'can_view' => false,
        ]);
        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffTwo->id,
            'module' => 'documents',
            'can_view' => true,
        ]);

        // Unchecking previously granted module sets can_view back to false
        $this->actingAs($admin)
            ->post(route('admin.access.update'), [
                'permissions' => [
                    $staffOne->id => [
                        'leave' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.access.index'));

        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffOne->id,
            'module' => 'memo',
            'can_view' => false,
        ]);
        $this->assertDatabaseHas('module_user', [
            'user_id' => $staffTwo->id,
            'module' => 'documents',
            'can_view' => false,
        ]);
    }

    public function test_module_routes_enforce_can_access_middleware(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        ModuleUser::create([
            'user_id' => $staff->id,
            'module' => 'leave',
            'can_view' => true,
        ]);
        ModuleUser::create([
            'user_id' => $staff->id,
            'module' => 'claim',
            'can_view' => false,
        ]);

        // Staff with access passes
        $this->actingAs($staff)
            ->get(route('modules.leave'))
            ->assertOk()
            ->assertSee('Cuti');

        // Staff with can_view = false or no row gets 403
        $this->actingAs($staff)->get(route('modules.claim'))->assertForbidden();
        $this->actingAs($staff)->get(route('modules.documents'))->assertForbidden();

        // Admin passes work modules automatically and is redirected from personal leave/claim pages
        foreach (['memo', 'project', 'helpdesk', 'calendar', 'documents'] as $moduleKey) {
            $this->actingAs($admin)->get(route('modules.'.$moduleKey))->assertOk();
        }
        $this->actingAs($admin)->get(route('modules.leave'))->assertRedirect(route('admin.leave-requests.index'));
        $this->actingAs($admin)->get(route('modules.claim'))->assertRedirect(route('admin.claims.index'));
    }

    public function test_dashboard_and_sidebar_reflect_user_role_and_module_access(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        $staff = User::factory()->create(['name' => 'Staf Terhad']);

        ModuleUser::create([
            'user_id' => $staff->id,
            'module' => 'leave',
            'can_view' => true,
        ]);

        $staffDashboard = $this->actingAs($staff)->get(route('dashboard'));
        $staffDashboard->assertOk();
        $staffDashboard->assertSee('Selamat datang, Staf Terhad');
        $staffDashboard->assertSee(route('modules.leave'), false);
        $staffDashboard->assertDontSee(route('modules.claim'), false);
        $staffDashboard->assertDontSee(route('admin.users.index'), false);
        $staffDashboard->assertDontSee(route('admin.access.index'), false);

        $adminDashboard = $this->actingAs($admin)->get(route('dashboard'));
        $adminDashboard->assertOk();
        $adminDashboard->assertSee('Selamat datang, Admin Utama');
        $adminDashboard->assertSee(route('admin.users.index'), false);
        $adminDashboard->assertSee(route('admin.access.index'), false);
        $adminDashboard->assertSee(route('modules.documents'), false);
    }

    public function test_database_seeder_creates_admin_and_two_sample_users(): void
    {
        config(['app.admin_seed_password' => 'SecretSeed123!']);

        $this->seed();

        $admin = User::where('email', 'admin@layersoft.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue($admin->is_active);
        $this->assertSame(3, User::count());
    }
}
