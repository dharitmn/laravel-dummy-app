<?php

declare(strict_types=1);

namespace App\Modules\RolePermission\Services;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    public function create(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);

            activity('role')->performedOn($role)->causedBy(auth()->user())->log('created');

            $this->flushCache();

            return $role;
        });
    }

    public function update(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);

            activity('role')->performedOn($role)->causedBy(auth()->user())->log('updated');

            $this->flushCache();

            return $role->refresh();
        });
    }

    public function delete(Role $role): void
    {
        activity('role')->performedOn($role)->causedBy(auth()->user())->log('deleted');

        $role->delete();

        $this->flushCache();
    }

    protected function flushCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
