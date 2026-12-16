<?php

namespace App\Policies;

use App\Models\Memo;
use App\Models\User;

class MemoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccess('memo');
    }

    public function view(User $user, Memo $memo): bool
    {
        return $user->canAccess('memo');
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Memo $memo): bool
    {
        return $user->is_admin;
    }

    public function delete(User $user, Memo $memo): bool
    {
        return $user->is_admin;
    }
}
