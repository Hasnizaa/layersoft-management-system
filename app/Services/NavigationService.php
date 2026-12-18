<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class NavigationService
{
    public function __construct(
        private readonly NavigationBadgeService $badges,
    ) {}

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

                if (! empty($item['badge'])) {
                    $item['badge_count'] = $this->badges->count($item['badge'], $user);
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
     * Breadcrumb trail for the current request (Dashboard is always the root).
     *
     * @return list<array{label: string, url: string|null}>
     */
    public function breadcrumb(Request $request, User $user): array
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($routeName === '' || $routeName === 'dashboard') {
            return [];
        }

        $crumbs = [['label' => __('nav.dashboard'), 'url' => route('dashboard')]];

        $special = [
            'notifications.*' => ['label' => __('notifications.page.title'), 'url' => route('notifications.index')],
            'settings.notifications.*' => ['label' => __('notifications.settings.title'), 'url' => route('settings.notifications.edit')],
            'profile.*' => ['label' => __('header.profile'), 'url' => route('profile.edit')],
        ];

        foreach ($special as $pattern => $crumb) {
            if ($request->routeIs($pattern)) {
                $crumbs[] = $crumb;

                return $crumbs;
            }
        }

        $groupLabels = config('navigation.groups', []);

        foreach (config('navigation.items', []) as $item) {
            $patterns = $item['active_routes'] ?? [$item['route']];
            if (! $request->routeIs(...$patterns)) {
                continue;
            }

            $groupKey = $item['group'] ?? null;
            if ($groupKey && isset($groupLabels[$groupKey])) {
                $crumbs[] = ['label' => __($groupLabels[$groupKey]), 'url' => null];
            }

            $crumbs[] = ['label' => __($item['label']), 'url' => null];

            return $crumbs;
        }

        return $crumbs;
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
