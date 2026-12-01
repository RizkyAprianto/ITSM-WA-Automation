<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

final class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->is_active && in_array($user->role, User::CISO_ROLES, true);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->role === 'admin';
    }

    public function transition(User $user, Ticket $ticket): bool
    {
        return $user->is_active && ($user->role === 'admin'
            || ($user->role === 'petugas' && (string) $ticket->assigned_to === (string) $user->id));
    }
}
