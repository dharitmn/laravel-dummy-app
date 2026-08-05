<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permission matrix per resource. Keep this the single source of truth —
     * policies and menus check these exact names.
     */
    protected const PERMISSIONS = [
        'dashboard' => ['view'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'customers' => ['view', 'create', 'update', 'delete'],
        'projects' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
        'activity' => ['view'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [];

        foreach (self::PERMISSIONS as $resource => $actions) {
            foreach ($actions as $action) {
                $all[] = "{$resource}.{$action}";
                Permission::findOrCreate("{$resource}.{$action}");
            }
        }

        Role::findOrCreate('admin')->syncPermissions($all);

        Role::findOrCreate('manager')->syncPermissions([
            'dashboard.view',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'activity.view',
        ]);

        Role::findOrCreate('staff')->syncPermissions([
            'dashboard.view',
            'customers.view',
            'projects.view', 'projects.update',
        ]);
    }
}
