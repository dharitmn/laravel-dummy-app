<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 1 task 1.8: the mobile bundle must not carry server secrets, and phones
 * must not get a default admin account (KNOWN_ISSUES K2, K3).
 */
class MobileBundleHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_secrets_are_removed_from_the_mobile_bundle_env(): void
    {
        $patterns = config('nativephp.cleanup_env_keys');

        $mustBeRemoved = [
            'DB_PASSWORD', 'DB_USERNAME', 'MAIL_PASSWORD', 'MAIL_USERNAME', 'REDIS_PASSWORD',
            'AWS_SECRET_ACCESS_KEY', 'STRIPE_KEY', 'STRIPE_SECRET', 'STRIPE_WEBHOOK_SECRET',
            'RAZORPAY_KEY_ID', 'RAZORPAY_KEY_SECRET', 'RAZORPAY_WEBHOOK_SECRET',
        ];

        foreach ($mustBeRemoved as $key) {
            $this->assertTrue(Str::is($patterns, $key), "{$key} would ship in the mobile bundle");
        }

        // The phone needs these to reach the server and boot correctly.
        foreach (['MOBILE_API_BASE_URL', 'NATIVEPHP_START_URL', 'NATIVEPHP_BOOT_MODE', 'APP_ENV'] as $key) {
            $this->assertFalse(Str::is($patterns, $key), "{$key} must stay in the mobile bundle");
        }

        // Uploads, CRM backups and preview credentials of the build machine (D13).
        foreach (['storage/app/private', 'storage/app/public'] as $folder) {
            $this->assertContains($folder, config('nativephp.cleanup_exclude_files'));
        }
    }

    public function test_the_baseline_migration_creates_no_admin_user_inside_the_native_shell(): void
    {
        $migration = require database_path('migrations/2026_08_05_100005_seed_baseline_data.php');
        User::query()->forceDelete();

        $this->withNativeShellEnv(fn () => $migration->up());
        $this->assertSame(0, User::query()->count());

        // On the server (no native shell) the first admin is still created.
        $migration->up();
        $this->assertSame(1, User::query()->count());
    }

    private function withNativeShellEnv(callable $callback): void
    {
        putenv('NATIVEPHP_RUNNING=true');
        $_ENV['NATIVEPHP_RUNNING'] = $_SERVER['NATIVEPHP_RUNNING'] = 'true';

        try {
            $callback();
        } finally {
            putenv('NATIVEPHP_RUNNING');
            unset($_ENV['NATIVEPHP_RUNNING'], $_SERVER['NATIVEPHP_RUNNING']);
        }
    }
}
