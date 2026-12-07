<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Requests;

use App\Modules\Settings\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.update');
    }

    protected function prepareForValidation(): void
    {
        $settings = (array) $this->input('settings', []);

        foreach (['app.currency', 'store.gstin', 'invoice.prefix'] as $key) {
            if (isset($settings[$key]) && is_string($settings[$key])) {
                $settings[$key] = strtoupper(trim($settings[$key]));
            }
        }

        $this->merge(['settings' => $settings]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Setting keys contain dots, so their rules are applied in withValidator().
        return [
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Per-key rules for settings that feed tax, payment and invoice logic.
     *
     * @return array<string, list<mixed>>
     */
    protected function keyRules(): array
    {
        return [
            'app.currency' => ['required', 'regex:/^[A-Z]{3}$/'],
            'store.gstin' => ['nullable', 'regex:'.config('india.gstin_pattern')],
            'store.state_code' => ['nullable', Rule::in(array_keys(config('india.gst_states')))],
            'store.address' => ['nullable', 'string', 'max:500'],
            // At most 4 characters keeps invoice numbers within GST's 16-character limit (D8).
            'invoice.prefix' => ['required', 'regex:/^[A-Z0-9]{1,4}$/'],
            'tax.prices_include_gst' => ['nullable', 'boolean'],
            'tax.shipping_gst_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax.shipping_sac_code' => ['nullable', 'regex:/^[0-9]{4,8}$/'],
            'payments.cod_enabled' => ['nullable', 'boolean'],
            'payments.cod_max_order_value' => ['nullable', 'numeric', 'min:0'],
            'inventory.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $settings = (array) $this->input('settings', []);

            // Reject unknown keys so clients can't invent settings.
            $known = Setting::query()->pluck('key')->all();

            foreach (array_keys($settings) as $key) {
                if (! in_array($key, $known, true)) {
                    $validator->errors()->add("settings.{$key}", 'Unknown setting key.');
                }
            }

            foreach ($this->keyRules() as $key => $rules) {
                if (! array_key_exists($key, $settings)) {
                    continue;
                }

                $check = validator(['value' => $settings[$key]], ['value' => $rules]);

                foreach ($check->errors()->get('value') as $message) {
                    $validator->errors()->add("settings.{$key}", str_replace('value', $this->labelFor($key), $message));
                }
            }

            // A GSTIN starts with the seller's GST state code.
            $gstin = (string) ($settings['store.gstin'] ?? '');
            $state = (string) ($settings['store.state_code'] ?? '');

            if ($gstin !== '' && $state !== '' && substr($gstin, 0, 2) !== $state) {
                $validator->errors()->add('settings.store.gstin', 'The GSTIN does not belong to the selected state.');
            }
        });
    }

    protected function labelFor(string $key): string
    {
        return (new Setting(['key' => $key]))->label();
    }
}
