<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

trait SeedsRolesAndPermissions
{
    protected function seedRoles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    protected function admin(): User
    {
        $this->seedRoles();

        return User::factory()->create()->syncRoles('admin');
    }

    protected function superAdmin(): User
    {
        $this->seedRoles();

        return User::factory()->create()->syncRoles('super-admin');
    }

    protected function productManager(): User
    {
        $this->seedRoles();

        return User::factory()->create()->syncRoles('product-manager');
    }

    protected function inventoryManager(): User
    {
        $this->seedRoles();

        return User::factory()->create()->syncRoles('inventory-manager');
    }

    /** A staff user with $role. Seeds the roles only once per test (seeding is slow). */
    protected function withRole(string $role): User
    {
        if (! \Spatie\Permission\Models\Role::query()->where('name', $role)->exists()) {
            $this->seedRoles();
        }

        return User::factory()->create()->syncRoles($role);
    }

    protected function staff(): User
    {
        $this->seedRoles();

        return User::factory()->create()->syncRoles('staff');
    }
}
