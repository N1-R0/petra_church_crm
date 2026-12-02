<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->isActive() && $u->hasPermission('view_members');
    }

    public function view(User $u, Member $m): bool
    {
        return $u->isActive() && ($u->hasPermission('view_member_profile') || $u->hasPermission('view_members') || $u->member_id === $m->id);
    }

    public function create(User $u): bool
    {
        return $u->isActive() && $u->hasPermission('create_members');
    }

    public function update(User $u, Member $m): bool
    {
        return $u->isActive() && $u->hasPermission('update_members');
    }

    public function delete(User $u, Member $m): bool
    {
        return $u->isActive() && $u->hasPermission('manage_users');
    }
}
