<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 7: the CRM customers and projects screens and APIs were removed (decision D12),
 * so their permissions are deleted with their role and user grants. Owner-directed
 * exception to the additive rule D7. The CRM tables and their rows are not touched.
 *
 * Rollback: run `php artisan migrate:rollback --step=1` to recreate the permissions with
 * the grants the roles had by default. Grants an admin added by hand are not restored.
 */
return new class extends Migration
{
    private const NAMES = [
        'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        'projects.view', 'projects.create', 'projects.update', 'projects.delete',
    ];

    /** Default grants before Phase 7, for down(). Super-admin and admin held them all. */
    private const DEFAULT_GRANTS = [
        'super-admin' => self::NAMES,
        'admin' => self::NAMES,
        'manager' => self::NAMES,
        'staff' => ['customers.view', 'projects.view', 'projects.update'],
    ];

    public function up(): void
    {
        $tables = config('permission.table_names');
        $ids = DB::table($tables['permissions'])->whereIn('name', self::NAMES)->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table($tables['role_has_permissions'])->whereIn('permission_id', $ids)->delete();
            DB::table($tables['model_has_permissions'])->whereIn('permission_id', $ids)->delete();
            DB::table($tables['permissions'])->whereIn('id', $ids)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $tables = config('permission.table_names');
        $now = now();

        foreach (self::NAMES as $name) {
            DB::table($tables['permissions'])->insertOrIgnore([
                'name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table($tables['permissions'])->whereIn('name', self::NAMES)->pluck('id', 'name');

        foreach (self::DEFAULT_GRANTS as $role => $names) {
            $roleId = DB::table($tables['roles'])->where('name', $role)->where('guard_name', 'web')->value('id');

            if ($roleId === null) {
                continue;
            }

            foreach ($names as $name) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore([
                    'permission_id' => $permissionIds[$name], 'role_id' => $roleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
