<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        // The admin role is the root of the permission system; keep it intact.
        return $user->can('roles.update') && $role->name !== 'admin';
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.delete')
            && $role->name !== 'admin'
            && $role->users()->count() === 0;
    }
}
