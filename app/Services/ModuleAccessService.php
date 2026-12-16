<?php

namespace App\Services;

use App\Models\ModuleUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ModuleAccessService
{
    /**
     * Retrieve non-admin users with their module permissions and configured modules.
     *
     * @return array{users: Collection<int, User>, modules: array<string, string>}
     */
    public function getMatrixData(): array
    {
        $users = User::query()
            ->where('is_admin', false)
            ->with('modulePermissions')
            ->orderBy('name')
            ->get();

        return [
            'users' => $users,
            'modules' => config('modules', []),
        ];
    }

    /**
     * Persist the module access matrix for all non-admin users.
     *
     * @param  array<int|string, array<string, mixed>>  $permissions
     */
    public function syncMatrix(array $permissions): void
    {
        $moduleKeys = array_keys(config('modules', []));
        $userIds = User::query()
            ->where('is_admin', false)
            ->pluck('id');

        if ($userIds->isEmpty() || $moduleKeys === []) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($userIds as $userId) {
            $userPermissions = $permissions[$userId] ?? $permissions[(string) $userId] ?? [];

            foreach ($moduleKeys as $module) {
                $rows[] = [
                    'user_id' => $userId,
                    'module' => $module,
                    'can_view' => filter_var($userPermissions[$module] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($rows): void {
            ModuleUser::upsert(
                $rows,
                ['user_id', 'module'],
                ['can_view', 'updated_at']
            );
        });
    }
}
