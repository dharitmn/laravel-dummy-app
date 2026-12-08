<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 6.7: adds the reviews permissions and grants them as listed in
 * RolePermissionSeeder::REVIEW_ROLE_PERMISSIONS. Additive only (decisions D7, D11).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->grant(
            RolePermissionSeeder::REVIEW_PERMISSIONS,
            RolePermissionSeeder::REVIEW_ROLE_PERMISSIONS,
        );
    }

    public function down(): void
    {
        // Permissions are left in place on rollback; removing them could strip access.
    }
};
