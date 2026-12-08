<?php

namespace Tests\Feature\Settings;

use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 1 task 1.7: India store, tax and payment settings (decisions D3, D6).
 */
class StoreSettingsTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private function settings(array $values)
    {
        return $this->actingAs($this->admin())->put('/admin/settings', ['settings' => $values]);
    }

    public function test_a_fresh_install_has_inr_and_the_store_tax_and_payment_keys(): void
    {
        $settings = app(SettingsService::class);

        $this->assertSame('INR', $settings->get('app.currency'));
        $this->assertTrue($settings->get('tax.prices_include_gst'));
        $this->assertTrue($settings->get('payments.cod_enabled'));

        foreach (['store.legal_name', 'store.gstin', 'store.state_code', 'tax.shipping_gst_rate', 'payments.cod_max_order_value'] as $key) {
            $this->assertTrue(Setting::query()->where('key', $key)->exists(), "Missing setting {$key}");
        }
    }

    public function test_the_migration_switches_the_old_usd_default_to_inr_only(): void
    {
        $migration = require database_path('migrations/2026_12_07_100003_add_store_tax_and_payment_settings.php');

        Setting::query()->where('key', 'app.currency')->update(['value' => 'USD']);
        $migration->up();
        $this->assertSame('INR', Setting::query()->where('key', 'app.currency')->value('value'));

        // A currency an admin chose deliberately is left alone.
        Setting::query()->where('key', 'app.currency')->update(['value' => 'EUR']);
        $migration->up();
        $this->assertSame('EUR', Setting::query()->where('key', 'app.currency')->value('value'));
    }

    public function test_valid_seller_gst_details_are_saved(): void
    {
        $this->settings([
            'store.legal_name' => 'Dummy Retail Pvt Ltd',
            'store.gstin' => '24aaacb1234c1z5',
            'store.state_code' => '24',
            'tax.shipping_gst_rate' => '18',
            'payments.cod_max_order_value' => '5000',
        ])->assertSessionHasNoErrors();

        $this->assertSame('24AAACB1234C1Z5', Setting::query()->where('key', 'store.gstin')->value('value'));
        $this->assertSame('24', Setting::query()->where('key', 'store.state_code')->value('value'));
    }

    public function test_an_invalid_gstin_is_rejected(): void
    {
        $this->settings(['store.gstin' => 'NOT-A-GSTIN'])
            ->assertSessionHasErrors('settings.store.gstin');
    }

    public function test_a_gstin_from_another_state_is_rejected(): void
    {
        $this->settings(['store.gstin' => '24AAACB1234C1Z5', 'store.state_code' => '27'])
            ->assertSessionHasErrors('settings.store.gstin');
    }

    public function test_an_unknown_state_code_is_rejected(): void
    {
        $this->settings(['store.state_code' => '99'])
            ->assertSessionHasErrors('settings.store.state_code');
    }

    public function test_negative_rates_and_limits_are_rejected(): void
    {
        $this->settings(['tax.shipping_gst_rate' => '-5', 'payments.cod_max_order_value' => '-1'])
            ->assertSessionHasErrors(['settings.tax.shipping_gst_rate', 'settings.payments.cod_max_order_value']);
    }

    public function test_the_settings_page_shows_the_state_picker_and_readable_labels(): void
    {
        $this->actingAs($this->admin())->get('/admin/settings')
            ->assertOk()
            ->assertSee("Select the seller's GST state", false)
            ->assertSee('24 — Gujarat')
            ->assertSee('Prices include GST')
            ->assertSee('COD max order value');
    }
}
