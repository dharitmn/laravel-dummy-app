<?php

namespace Database\Seeders;

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Default settings. firstOrCreate never overwrites a value an admin changed.
     * Store, tax and payment keys support the India launch (decisions D3, D6):
     * no tax rate or charge is hardcoded anywhere else.
     */
    public const DEFAULTS = [
        ['key' => 'app.name', 'value' => null, 'group' => 'general', 'type' => 'string'],
        ['key' => 'app.timezone', 'value' => 'UTC', 'group' => 'general', 'type' => 'string'],
        ['key' => 'app.currency', 'value' => 'INR', 'group' => 'general', 'type' => 'string'],
        ['key' => 'notifications.email_enabled', 'value' => '1', 'group' => 'notifications', 'type' => 'boolean'],
        ['key' => 'notifications.push_enabled', 'value' => '1', 'group' => 'notifications', 'type' => 'boolean'],
        ['key' => 'projects.default_priority', 'value' => 'medium', 'group' => 'projects', 'type' => 'string'],

        // Seller identity for GST invoices and the intra/inter-state decision.
        ['key' => 'store.legal_name', 'value' => '', 'group' => 'store', 'type' => 'string'],
        ['key' => 'store.gstin', 'value' => '', 'group' => 'store', 'type' => 'string'],
        ['key' => 'store.state_code', 'value' => '', 'group' => 'store', 'type' => 'string'],
        // Registered address printed on GST invoices (Phase 5).
        ['key' => 'store.address', 'value' => '', 'group' => 'store', 'type' => 'string'],
        // GST invoice numbers: PREFIX-YYYY-NNNNNN, e.g. INV-2627-000001 (decision D8).
        ['key' => 'invoice.prefix', 'value' => 'INV', 'group' => 'invoice', 'type' => 'string'],

        // Indian retail prices (MRP) are normally quoted inclusive of all taxes.
        ['key' => 'tax.prices_include_gst', 'value' => '1', 'group' => 'tax', 'type' => 'boolean'],
        // Empty means no GST is added to shipping charges until the owner's
        // accountant confirms the treatment.
        ['key' => 'tax.shipping_gst_rate', 'value' => '', 'group' => 'tax', 'type' => 'string'],
        // SAC code printed on the shipping line of GST invoices, for example 996812 (D8).
        ['key' => 'tax.shipping_sac_code', 'value' => '', 'group' => 'tax', 'type' => 'string'],

        ['key' => 'payments.cod_enabled', 'value' => '1', 'group' => 'payments', 'type' => 'boolean'],
        // Empty means no maximum order value for cash on delivery.
        ['key' => 'payments.cod_max_order_value', 'value' => '', 'group' => 'payments', 'type' => 'string'],

        // Default for variants without their own threshold: a low-stock alert is sent when
        // available stock falls to this number or below (Phase 3).
        ['key' => 'inventory.low_stock_threshold', 'value' => '5', 'group' => 'inventory', 'type' => 'integer'],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $setting) {
            if ($setting['key'] === 'app.name') {
                $setting['value'] = config('app.name');
            }

            Setting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
