<?php

use App\Modules\Settings\Services\SettingsService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 3: adds the store-wide low-stock threshold (inventory.low_stock_threshold).
 * Additive and idempotent: existing setting values are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new SettingsSeeder)->run();

        app(SettingsService::class)->flush();
    }

    public function down(): void
    {
        // Settings are left in place on rollback; they hold admin-entered values.
    }
};
