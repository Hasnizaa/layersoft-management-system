<?php

namespace Database\Seeders;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\ModuleUser;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(LeaveTypeSeeder::class);

        $adminPassword = config('app.admin_seed_password');

        if (! is_string($adminPassword) || $adminPassword === '') {
            throw new RuntimeException('ADMIN_SEED_PASSWORD tidak ditetapkan dalam konfigurasi (.env).');
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@layersoft.test'],
            [
                'name' => 'Admin Layersoft',
                'password' => Hash::make($adminPassword),
                'employee_no' => 'LY-001',
                'department' => 'Pengurusan',
                'phone' => '012-0000001',
                'is_admin' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $staffOne = User::updateOrCreate(
            ['email' => 'staff1@layersoft.test'],
            [
                'name' => 'Ahmad Razak',
                'password' => Hash::make('password'),
                'employee_no' => 'LY-002',
                'department' => 'Operasi',
                'phone' => '012-0000002',
                'is_admin' => false,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $staffTwo = User::updateOrCreate(
            ['email' => 'staff2@layersoft.test'],
            [
                'name' => 'Siti Aminah',
                'password' => Hash::make('password'),
                'employee_no' => 'LY-003',
                'department' => 'Kewangan',
                'phone' => '012-0000003',
                'is_admin' => false,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->seedDefaultModules($staffOne, ['leave', 'claim', 'memo']);
        $this->seedDefaultModules($staffTwo, ['project', 'helpdesk', 'documents']);

        foreach ([$admin, $staffOne, $staffTwo] as $user) {
            $this->seedLeaveBalances($user);
        }
    }

    /**
     * Seed default leave balances for the current year.
     */
    protected function seedLeaveBalances(User $user): void
    {
        $year = now()->year;
        $defaults = config('leave.default_entitlements', []);

        foreach (LeaveType::all() as $type) {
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
    }

    /**
     * Seed default module permissions for a sample user.
     *
     * @param  list<string>  $allowedModules
     */
    protected function seedDefaultModules(User $user, array $allowedModules): void
    {
        foreach (array_keys(config('modules', [])) as $module) {
            ModuleUser::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'module' => $module,
                ],
                [
                    'can_view' => in_array($module, $allowedModules, true),
                ]
            );
        }
    }
}
