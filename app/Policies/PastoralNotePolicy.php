<?php

namespace App\Policies;

use App\Models\PastoralNote;
use App\Models\User;

class PastoralNotePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isActive() && $u->hasPermission('view_member_pastoral_history');
    }

    public function view(User $u, PastoralNote $n): bool
    {
        return $u->isActive() && $u->hasPermission('view_member_pastoral_history');
    }

    public function create(User $u): bool
    {
        return $u->isActive() && $u->hasPermission('view_member_pastoral_history');
    }

    public function update(User $u, PastoralNote $n): bool
    {
        return $u->isActive() && ($u->hasPermission('view_member_pastoral_history') && ($n->author_id === $u->id || $u->hasRole('lead_pastor')));
    }

    public function delete(User $u, PastoralNote $n): bool
    {
        return $u->isActive() && ($u->hasRole('lead_pastor') || $n->author_id === $u->id);
    }
}
