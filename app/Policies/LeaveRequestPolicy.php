<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    /**
     * Determine whether the user can view the leave request and its attachment.
     */
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->is_admin || $user->id === $leaveRequest->user_id;
    }

    /**
     * Determine whether the user can cancel the pending leave request.
     */
    public function cancel(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->id === $leaveRequest->user_id && $leaveRequest->isPending();
    }

    /**
     * Determine whether the user can approve or reject the leave request.
     */
    public function decide(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->is_admin;
    }
}
