<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 4: adds the commerce permissions (shipping methods, orders, refunds) and grants
 * them to super-admin, admin, order-manager and support as listed in
 * RolePermissionSeeder::COMMERCE_ROLE_PERMISSIONS. Additive only (decision D7).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->grant(
            RolePermissionSeeder::COMMERCE_PERMISSIONS,
            RolePermissionSeeder::COMMERCE_ROLE_PERMISSIONS,
        );
    }

    public function down(): void
    {
        // Permissions are left in place on rollback; removing them could strip access.
    }
};
