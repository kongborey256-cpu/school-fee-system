<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() && $actor->isActive();
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->isActive() && $target->isStaff();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin() && $actor->isActive();
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->isAdmin() || ! $actor->isActive()) {
            return false;
        }

        if ($actor->is($target)) {
            return false;
        }

        return in_array($target->role, [Role::Admin, Role::Cashier], true);
    }
}
