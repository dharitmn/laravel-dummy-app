<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Baseline data as a migration (not just a seeder) so the NativePHP shell —
 * which runs `migrate --force` on first boot against its own on-device
 * SQLite database — produces a usable app without a manual seed step.
 * Everything here is idempotent, so re-running on the web database is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolePermissionSeeder)->run();
        (new SettingsSeeder)->run();

        if (User::query()->count() === 0) {
            $admin = User::query()->create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => 'password', // change immediately in production
                'email_verified_at' => now(),
            ]);
            $admin->syncRoles('admin');
        }
    }

    public function down(): void
    {
        // Baseline data is left in place on rollback.
    }
};
