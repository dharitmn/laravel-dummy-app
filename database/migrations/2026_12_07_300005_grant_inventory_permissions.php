<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 3: adds the inventory permissions and grants them to super-admin, admin,
 * inventory-manager (view and adjust) and product-manager (view). Additive only
 * (decision D7): no other role or permission changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->grant(
            RolePermissionSeeder::INVENTORY_PERMISSIONS,
            RolePermissionSeeder::INVENTORY_ROLE_PERMISSIONS,
        );
    }

    public function down(): void
    {
        // Permissions are left in place on rollback; removing them could strip access.
    }
};
