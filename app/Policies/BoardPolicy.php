<?php

namespace App\Policies;

use App\Models\Board;
use App\Models\User;

class BoardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccess('project');
    }

    public function view(User $user, Board $board): bool
    {
        if (! $user->canAccess('project')) {
            return false;
        }

        return $user->is_admin || $board->isMember($user);
    }

    public function create(User $user): bool
    {
        if (! $user->canAccess('project')) {
            return false;
        }

        return $user->is_admin || (bool) config('projects.users_can_create_boards', false);
    }

    public function update(User $user, Board $board): bool
    {
        return $user->is_admin || $board->owner_id === $user->id;
    }

    public function manageMembers(User $user, Board $board): bool
    {
        return $user->is_admin || $board->owner_id === $user->id;
    }

    public function manageBoardContent(User $user, Board $board): bool
    {
        if (! $user->canAccess('project')) {
            return false;
        }

        return $user->is_admin || $board->isMember($user);
    }

    public function archive(User $user, Board $board): bool
    {
        return $this->update($user, $board);
    }
}
