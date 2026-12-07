<?php

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Adds the e-commerce staff roles (super-admin, product-manager,
 * inventory-manager, order-manager, support, marketing) to existing databases.
 * Idempotent: the seeder only creates missing roles and permissions and resets
 * seeded roles to their defined permissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->run();
    }

    public function down(): void
    {
        // Roles are left in place on rollback; removing them could strip access.
    }
};
