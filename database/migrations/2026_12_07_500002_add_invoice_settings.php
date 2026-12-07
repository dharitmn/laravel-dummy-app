<?php

use App\Modules\Settings\Services\SettingsService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 5: adds store.address, invoice.prefix and tax.shipping_sac_code for GST invoices
 * (decision D8).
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
