<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\User;

class ClaimPolicy
{
    public function view(User $user, Claim $claim): bool
    {
        return $user->is_admin || $user->id === $claim->user_id;
    }

    public function update(User $user, Claim $claim): bool
    {
        return $user->id === $claim->user_id && $claim->isPending();
    }

    public function delete(User $user, Claim $claim): bool
    {
        return $user->id === $claim->user_id && $claim->isPending();
    }

    public function decide(User $user, Claim $claim): bool
    {
        return $user->is_admin;
    }
}
