<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Policies;

use App\Models\User;
use App\Modules\RolePermission\Enums\StaffRole;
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
        // Super-admin and admin are the root of the permission system; keep them intact.
        return $user->can('roles.update') && ! StaffRole::isProtectedName($role->name);
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.delete')
            && ! StaffRole::isProtectedName($role->name)
            && $role->users()->count() === 0;
    }
}
