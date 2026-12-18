<?php

namespace App\Services;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationPreferenceService
{
    /**
     * Per-request cache of user preferences, keyed by user ID. The service is
     * registered as a scoped binding so this cache is reset for every request.
     *
     * @var array<int, Collection<string, NotificationPreference>>
     */
    protected array $requestCache = [];

    /**
     * Resolve enabled notification channels for a user and event key.
     *
     * @return list<string>
     */
    public function channelsFor(User $user, string $eventKey): array
    {
        // Event keys contain dots, so they must be looked up literally
        // instead of through config's dot notation.
        $events = config('notifications.events', []);
        $event = $events[$eventKey] ?? null;
        if (! is_array($event)) {
            return ['database'];
        }

        $defaults = $event['default_channels'] ?? ['database'];
        $locked = (bool) ($event['locked'] ?? false);

        if ($locked) {
            return array_values($defaults);
        }

        $prefs = $this->getUserPreferences($user);
        $override = $prefs->get($eventKey);

        if (! $override) {
            return array_values($defaults);
        }

        $channels = [];
        if ($override->via_database) {
            $channels[] = 'database';
        }
        if ($override->via_mail) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Get all relevant events for a user, grouped by module, with current effective settings.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function forUser(User $user): array
    {
        $events = config('notifications.events', []);
        $prefs = $this->getUserPreferences($user);
        $grouped = [];

        foreach ($events as $key => $event) {
            $audience = $event['audience'] ?? 'both';
            if ($audience === 'admin' && ! $user->is_admin) {
                continue;
            }
            if ($audience === 'user' && $user->is_admin) {
                continue;
            }

            $defaults = $event['default_channels'] ?? ['database'];
            $locked = (bool) ($event['locked'] ?? false);
            $override = $prefs->get($key);

            $viaDatabase = $locked
                ? in_array('database', $defaults, true)
                : ($override ? $override->via_database : in_array('database', $defaults, true));

            $viaMail = $locked
                ? in_array('mail', $defaults, true)
                : ($override ? $override->via_mail : in_array('mail', $defaults, true));

            $group = $event['group'] ?? 'general';
            $grouped[$group][] = [
                'key' => $key,
                'group' => $group,
                'label_key' => $event['label_key'] ?? $key,
                'description_key' => $event['description_key'] ?? '',
                'locked' => $locked,
                'default_channels' => $defaults,
                'via_database' => $viaDatabase,
                'via_mail' => $viaMail,
            ];
        }

        return $grouped;
    }

    /**
     * Save user preferences. Locked events cannot be disabled.
     *
     * @param  array<string, array{via_database?: bool, via_mail?: bool}>  $input
     */
    public function updateForUser(User $user, array $input): void
    {
        $events = config('notifications.events', []);

        foreach ($events as $key => $event) {
            $audience = $event['audience'] ?? 'both';
            if ($audience === 'admin' && ! $user->is_admin) {
                continue;
            }
            if ($audience === 'user' && $user->is_admin) {
                continue;
            }

            $locked = (bool) ($event['locked'] ?? false);
            $defaults = $event['default_channels'] ?? ['database'];

            if ($locked) {
                $viaDatabase = in_array('database', $defaults, true);
                $viaMail = in_array('mail', $defaults, true);
            } else {
                $row = $input[$key] ?? [];
                $viaDatabase = (bool) ($row['via_database'] ?? false);
                $viaMail = (bool) ($row['via_mail'] ?? false);
            }

            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id, 'event_key' => $key],
                ['via_database' => $viaDatabase, 'via_mail' => $viaMail]
            );
        }

        $this->clearCache($user->id);
    }

    /**
     * Restore all notification preferences for a user to config defaults.
     */
    public function restoreDefaults(User $user): void
    {
        NotificationPreference::where('user_id', $user->id)->delete();
        $this->clearCache($user->id);
    }

    public function clearCache(?int $userId = null): void
    {
        if ($userId === null) {
            $this->requestCache = [];
        } else {
            unset($this->requestCache[$userId]);
        }
    }

    /**
     * @return Collection<string, NotificationPreference>
     */
    protected function getUserPreferences(User $user): Collection
    {
        if (! isset($this->requestCache[$user->id])) {
            $this->requestCache[$user->id] = NotificationPreference::where('user_id', $user->id)
                ->get()
                ->keyBy('event_key');
        }

        return $this->requestCache[$user->id];
    }
}
