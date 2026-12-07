<?php

use App\Modules\Settings\Models\Setting;
use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * India launch settings (decisions D3 and D6): adds the store, tax and payment
 * keys and switches the currency to INR where it still holds the old USD
 * default. A currency an admin set to anything else is left alone. Additive
 * and idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new SettingsSeeder)->run();

        Setting::query()
            ->where('key', 'app.currency')
            ->where('value', 'USD')
            ->update(['value' => 'INR']);

        Cache::forget('app_settings');
    }

    public function down(): void
    {
        // Settings are left in place on rollback; they hold admin-entered values.
    }
};
