<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 2: adds the catalog permissions and grants them to super-admin, admin and
 * product-manager. Additive only (decision D7): no other role or permission changes,
 * so edits made in the roles screen are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->grant(
            RolePermissionSeeder::CATALOG_PERMISSIONS,
            RolePermissionSeeder::CATALOG_ROLE_PERMISSIONS,
        );
    }

    public function down(): void
    {
        // Permissions are left in place on rollback; removing them could strip access.
    }
};
