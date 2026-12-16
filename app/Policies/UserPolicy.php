<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view the user list.
     */
    public function viewAny(User $authUser): bool
    {
        return $authUser->is_admin;
    }

    /**
     * Determine whether the user can create users.
     */
    public function create(User $authUser): bool
    {
        return $authUser->is_admin;
    }

    /**
     * Determine whether the user can update the target user.
     */
    public function update(User $authUser, User $targetUser): bool
    {
        return $authUser->is_admin;
    }

    /**
     * Determine whether the user can activate or deactivate the target user.
     */
    public function toggleActive(User $authUser, User $targetUser): bool
    {
        return $authUser->is_admin && $authUser->isNot($targetUser);
    }

    /**
     * Disallow deleting users; use deactivation instead.
     */
    public function delete(User $authUser, User $targetUser): bool
    {
        return false;
    }
}
