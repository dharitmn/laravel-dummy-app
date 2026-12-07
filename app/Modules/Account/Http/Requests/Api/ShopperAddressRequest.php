<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Indian addresses: GST state code from config('india.gst_states'), six-digit PIN code,
 * ten-digit mobile number, optional buyer GSTIN that must belong to the same state.
 * Used for create (POST) and update (PUT, all fields again).
 */
class ShopperAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['recipient_name', 'line1', 'line2', 'landmark', 'city', 'label', 'postal_code'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field)) ?: null;
            }
        }

        if (is_string($this->input('phone'))) {
            $digits = preg_replace('/\D+/', '', $this->input('phone'));
            // Accept +91 / 0 prefixes; store the 10-digit number.
            $merge['phone'] = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        }

        if (is_string($this->input('gstin'))) {
            $merge['gstin'] = strtoupper(trim($this->input('gstin'))) ?: null;
        }

        foreach (['is_default_shipping', 'is_default_billing'] as $flag) {
            if ($this->has($flag)) {
                $merge[$flag] = $this->boolean($flag);
            }
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:40'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state_code' => ['required', 'string', Rule::in(array_keys(config('india.gst_states')))],
            'postal_code' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'gstin' => ['nullable', 'regex:'.config('india.gstin_pattern')],
            'is_default_shipping' => ['sometimes', 'boolean'],
            'is_default_billing' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $gstin = (string) $this->input('gstin');
            $state = (string) $this->input('state_code');

            if ($gstin !== '' && $state !== '' && substr($gstin, 0, 2) !== $state) {
                $validator->errors()->add('gstin', 'The GSTIN does not belong to the selected state.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'postal_code.regex' => 'Enter a 6-digit PIN code.',
            'state_code.in' => 'Choose a valid state.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
        ];
    }
}
