<?php

namespace App\Services;

use App\Models\User;

class NavigationService
{
    /**
     * Build grouped sidebar navigation items permitted for the given user.
     *
     * @return list<array{key: string, label: string, items: list<array<string, mixed>>}>
     */
    public function forUser(User $user): array
    {
        if (! $user->is_admin) {
            $user->loadMissing('modulePermissions');
        }

        $groupLabels = config('navigation.groups', []);
        $items = config('navigation.items', []);

        $grouped = [];

        foreach ($groupLabels as $groupKey => $groupLabelKey) {
            $visibleItems = [];

            foreach ($items as $item) {
                if (($item['group'] ?? null) !== $groupKey) {
                    continue;
                }

                if (! $this->isVisibleToUser($item, $user)) {
                    continue;
                }

                $visibleItems[] = $item;
            }

            if ($visibleItems !== []) {
                $grouped[] = [
                    'key' => $groupKey,
                    'label' => $groupLabelKey,
                    'items' => $visibleItems,
                ];
            }
        }

        return $grouped;
    }

    /**
     * Determine whether a single navigation item is visible to the user.
     *
     * @param  array<string, mixed>  $item
     */
    private function isVisibleToUser(array $item, User $user): bool
    {
        $roles = $item['roles'] ?? 'both';

        if ($user->is_admin) {
            return in_array($roles, ['admin', 'both'], true);
        }

        if (! in_array($roles, ['user', 'both'], true)) {
            return false;
        }

        $module = $item['module'] ?? null;

        if ($module !== null) {
            return $user->canAccess($module);
        }

        return true;
    }
}
