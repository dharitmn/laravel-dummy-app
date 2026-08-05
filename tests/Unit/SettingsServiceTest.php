<?php

namespace Tests\Unit;

use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_values_are_cast_by_declared_type(): void
    {
        Setting::create(['key' => 'flag', 'value' => '1', 'type' => 'boolean']);
        Setting::create(['key' => 'limit', 'value' => '42', 'type' => 'integer']);
        Setting::create(['key' => 'label', 'value' => 'hello', 'type' => 'string']);

        $service = app(SettingsService::class);

        $this->assertTrue($service->get('flag'));
        $this->assertSame(42, $service->get('limit'));
        $this->assertSame('hello', $service->get('label'));
        $this->assertSame('fallback', $service->get('missing', 'fallback'));
    }

    public function test_update_persists_and_busts_the_cache(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());

        Setting::create(['key' => 'label', 'value' => 'before', 'type' => 'string']);

        $service = app(SettingsService::class);
        $this->assertSame('before', $service->get('label'));

        $service->update(['label' => 'after']);

        $this->assertSame('after', $service->get('label'));
        $this->assertDatabaseHas('settings', ['key' => 'label', 'value' => 'after']);
    }
}
