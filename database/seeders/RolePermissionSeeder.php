<?php

namespace Database\Seeders;

use App\Modules\RolePermission\Enums\StaffRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permission matrix per resource. Keep this the single source of truth —
     * policies and menus check these exact names. Each e-commerce phase adds
     * its module's permissions here (docs/ecommerce/IMPLEMENTATION_STATUS.md).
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

    /**
     * E-commerce staff roles. They start with dashboard access only; later phases
     * grant them their module permissions (for example catalog.* to product-manager).
     */
    protected const COMMERCE_ROLE_PERMISSIONS = [
        'product-manager' => ['dashboard.view'],
        'inventory-manager' => ['dashboard.view'],
        'order-manager' => ['dashboard.view'],
        'support' => ['dashboard.view'],
        'marketing' => ['dashboard.view'],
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

        // Super-admin and admin hold every permission. Super-admin is additionally
        // the only role that may grant super-admin or manage super-admin users.
        Role::findOrCreate(StaffRole::SuperAdmin->value)->syncPermissions($all);
        Role::findOrCreate(StaffRole::Admin->value)->syncPermissions($all);

        Role::findOrCreate(StaffRole::Manager->value)->syncPermissions([
            'dashboard.view',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'activity.view',
        ]);

        Role::findOrCreate(StaffRole::Staff->value)->syncPermissions([
            'dashboard.view',
            'customers.view',
            'projects.view', 'projects.update',
        ]);

        foreach (self::COMMERCE_ROLE_PERMISSIONS as $role => $permissions) {
            Role::findOrCreate($role)->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
