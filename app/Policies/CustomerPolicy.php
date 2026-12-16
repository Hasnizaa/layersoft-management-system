<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccess('documents');
    }

    public function create(User $user): bool
    {
        return $user->canAccess('documents');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->canAccess('documents');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->canAccess('documents') && ! $customer->documents()->exists();
    }
}
