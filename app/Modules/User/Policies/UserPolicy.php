<?php

declare(strict_types=1);

namespace App\Modules\User\Policies;

use App\Models\User;
use App\Modules\RolePermission\Enums\StaffRole;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('users.update') && $this->mayManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        // Nobody deletes their own account from the admin panel.
        return $user->can('users.delete') && $user->isNot($model) && $this->mayManage($user, $model);
    }

    /**
     * Only a super-admin may edit or delete a super-admin account.
     */
    protected function mayManage(User $user, User $model): bool
    {
        return ! $model->hasRole(StaffRole::SuperAdmin->value)
            || $user->hasRole(StaffRole::SuperAdmin->value);
    }
}
