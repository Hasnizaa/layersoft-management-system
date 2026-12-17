<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccess('helpdesk');
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->canAccess('helpdesk')) {
            return false;
        }

        return $user->is_admin || (int) $ticket->assigned_to === (int) $user->id;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->is_admin && $user->canAccess('helpdesk');
    }

    public function manageSettings(User $user): bool
    {
        return $user->is_admin;
    }
}
