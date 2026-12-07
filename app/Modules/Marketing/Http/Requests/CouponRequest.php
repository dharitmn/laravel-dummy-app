<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Requests;

use App\Modules\Marketing\Enums\CouponType;
use App\Modules\Marketing\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Create and update a coupon from the admin screen. Dates are entered in the store's
 * time zone (shop.timezone) and stored in UTC.
 */
class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        $coupon = $this->route('coupon');

        return $coupon instanceof Coupon
            ? $this->user()->can('update', $coupon)
            : $this->user()->can('create', Coupon::class);
    }

    protected function prepareForValidation(): void
    {
        $blankToNull = fn (string $key) => filled($this->input($key)) ? $this->input($key) : null;

        $this->merge([
            'code' => Coupon::normalise((string) $this->input('code')),
            'min_subtotal' => $blankToNull('min_subtotal'),
            'max_discount' => $this->input('type') === CouponType::Percent->value ? $blankToNull('max_discount') : null,
            'usage_limit' => $blankToNull('usage_limit'),
            'per_customer_limit' => $blankToNull('per_customer_limit'),
            'starts_at' => $blankToNull('starts_at'),
            'ends_at' => $blankToNull('ends_at'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', $this->input('type') === CouponType::Percent->value ? 'max:100' : 'max:9999999.99'],
            'min_subtotal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
            'max_discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999.99'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...(filled($this->input('starts_at')) ? ['after:starts_at'] : [])],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Use letters, numbers, dashes and underscores only.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function couponData(): array
    {
        $data = $this->validated();
        $zone = config('shop.timezone');

        foreach (['starts_at', 'ends_at'] as $key) {
            $data[$key] = $data[$key] === null ? null : Carbon::parse($data[$key], $zone)->utc();
        }

        return $data + ['is_active' => false];
    }
}
