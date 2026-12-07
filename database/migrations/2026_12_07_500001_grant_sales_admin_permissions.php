<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 5: adds the shoppers, coupons, banners and reports permissions and grants them as
 * listed in RolePermissionSeeder::SALES_ADMIN_ROLE_PERMISSIONS. Additive only (decision D7).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->grant(
            RolePermissionSeeder::SALES_ADMIN_PERMISSIONS,
            RolePermissionSeeder::SALES_ADMIN_ROLE_PERMISSIONS,
        );
    }

    public function down(): void
    {
        // Permissions are left in place on rollback; removing them could strip access.
    }
};
