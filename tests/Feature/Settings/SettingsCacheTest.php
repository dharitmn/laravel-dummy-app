<?php

namespace Tests\Feature\Settings;

use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * The settings cache must survive serialization. config/cache.php sets
 * serializable_classes to false, so the database and file stores used outside tests
 * refuse to rebuild objects: cached values must be plain arrays.
 */
class SettingsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_read_back_from_a_serializing_cache_store(): void
    {
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        $settings = app(SettingsService::class);

        $this->assertSame('INR', $settings->get('app.currency'), 'first read (computed)');
        $this->assertSame('INR', app(SettingsService::class)->get('app.currency'), 'second read (from the cache)');
        $this->assertTrue(app(SettingsService::class)->get('tax.prices_include_gst'));
    }
}
