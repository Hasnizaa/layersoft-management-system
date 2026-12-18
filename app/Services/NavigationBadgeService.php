<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\LeaveRequest;
use App\Models\Ticket;
use App\Models\User;

class NavigationBadgeService
{
    /**
     * Per-request count cache, keyed by badge + user.
     *
     * @var array<string, int>
     */
    private array $cache = [];

    public function count(string $key, User $user): int
    {
        $cacheKey = $key.':'.$user->id;

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        return $this->cache[$cacheKey] = match ($key) {
            'pending_leave' => $user->is_admin
                ? LeaveRequest::query()->where('status', LeaveRequest::STATUS_PENDING)->count()
                : LeaveRequest::query()->where('user_id', $user->id)->where('status', LeaveRequest::STATUS_PENDING)->count(),
            'pending_claims' => $user->is_admin
                ? Claim::query()->where('status', Claim::STATUS_PENDING)->count()
                : Claim::query()->where('user_id', $user->id)->where('status', Claim::STATUS_PENDING)->count(),
            'open_tickets' => $user->is_admin
                ? Ticket::query()->open()->count()
                : Ticket::query()->open()->where('assigned_to', $user->id)->count(),
            default => 0,
        };
    }
}
