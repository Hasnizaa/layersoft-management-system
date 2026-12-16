<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_user_management_and_regular_user_gets_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();

        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_can_search_users_with_pagination(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ketua Admin']);
        User::factory()->create(['name' => 'Zainal Abidin', 'employee_no' => 'EMP-100', 'department' => 'IT']);
        User::factory()->create(['name' => 'Farah Nadia', 'employee_no' => 'EMP-200', 'department' => 'HR']);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'Zainal']));

        $response->assertOk();
        $response->assertSee('Zainal Abidin');
        $response->assertDontSee('Farah Nadia');
    }

    public function test_admin_can_create_user_and_password_is_required(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Staf Baharu',
                'email' => 'stafbaharu@layersoft.test',
                'employee_no' => 'LY-099',
                'department' => 'Kejuruteraan',
                'phone' => '019-1234567',
                'is_admin' => '0',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('password');

        $response = $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Staf Baharu',
                'email' => 'stafbaharu@layersoft.test',
                'employee_no' => 'LY-099',
                'department' => 'Kejuruteraan',
                'phone' => '019-1234567',
                'is_admin' => '0',
                'password' => 'Rahsia123!',
                'password_confirmation' => 'Rahsia123!',
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'stafbaharu@layersoft.test',
            'employee_no' => 'LY-099',
            'department' => 'Kejuruteraan',
            'is_admin' => false,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_edit_user_with_optional_password(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        // Update without password keeps existing password
        $this->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'name' => 'Nama Kemaskini',
                'email' => $staff->email,
                'employee_no' => 'LY-555',
                'department' => 'Operasi',
                'phone' => '011-2233445',
                'is_admin' => '0',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $staff->refresh();
        $this->assertSame('Nama Kemaskini', $staff->name);
        $this->assertSame('LY-555', $staff->employee_no);
        $this->assertTrue(Hash::check('OldPassword123!', $staff->password));

        // Update with password changes it
        $this->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'name' => 'Nama Kemaskini',
                'email' => $staff->email,
                'employee_no' => 'LY-555',
                'department' => 'Operasi',
                'phone' => '011-2233445',
                'is_admin' => '0',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('NewPassword123!', $staff->refresh()->password));
    }

    public function test_admin_can_activate_and_deactivate_other_users_but_cannot_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $staff))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($staff->refresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $staff))
            ->assertRedirect(route('admin.users.index'));

        $this->assertTrue($staff->refresh()->is_active);

        $this->actingAs($admin)
            ->delete('/admin/users/'.$staff->id)
            ->assertStatus(405);

        $this->assertDatabaseHas('users', ['id' => $staff->id]);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertForbidden();

        $this->assertTrue($admin->refresh()->is_active);

        $this->actingAs($admin)
            ->from(route('admin.users.edit', $admin))
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'is_admin' => '0',
            ])
            ->assertSessionHasErrors('is_admin');

        $this->assertTrue($admin->refresh()->is_admin);
    }
}
