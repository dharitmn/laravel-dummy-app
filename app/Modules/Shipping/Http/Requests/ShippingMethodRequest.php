<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Http\Requests;

use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create and update a shipping method from the admin screen.
 */
class ShippingMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $method = $this->route('shipping_method');

        return $method instanceof ShippingMethod
            ? $this->user()->can('update', $method)
            : $this->user()->can('create', ShippingMethod::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::slug((string) ($this->input('code') ?: $this->input('name')), '_'),
            'free_over_amount' => filled($this->input('free_over_amount')) ? $this->input('free_over_amount') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $method = $this->route('shipping_method');

        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('shipping_methods', 'code')->ignore($method?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'delivery_estimate' => ['nullable', 'string', 'max:60'],
            'driver' => ['required', Rule::in(array_keys(config('shop.shipping_drivers')))],
            'rate' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'free_over_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'is_cod_available' => ['boolean'],
            'is_active' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function methodData(): array
    {
        return [...$this->validated(), 'position' => (int) $this->input('position', 0)];
    }
}
