<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserAccessPolicy
{
    public function update(User $actor, User $target): bool
    {
        if ($actor->id === $target->id || ! $actor->hasPermission('users.manage')) {
            return false;
        }

        return $actor->hasRole(Role::SuperAdministrator)
            || (! $target->hasRole(Role::SuperAdministrator) && ! $target->hasRole(Role::SchoolAdministrator));
    }
}
