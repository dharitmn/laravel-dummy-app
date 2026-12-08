<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Http\Requests\Api;

use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Checkout\Enums\PaymentChoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /checkout/quote and POST /checkout (customer API), and of the storefront
 * website's place-order form. Addresses must be the shopper's own.
 * Prices and totals are never accepted from the client.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $own = fn () => Rule::exists('shopper_addresses', 'uuid')
            ->where('shopper_account_id', $this->user()->id)
            ->whereNull('deleted_at');

        return [
            'shipping_address_id' => ['required', 'uuid', $own()],
            'billing_address_id' => ['nullable', 'uuid', $own()],
            'shipping_method' => ['required', 'string', 'max:50'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'payment_method' => [$this->routeIs('api.shop.checkout.store', 'shop.checkout.store') ? 'required' : 'nullable', Rule::enum(PaymentChoice::class)],
        ];
    }

    public function shippingAddress(): ShopperAddress
    {
        return $this->address($this->validated('shipping_address_id'));
    }

    public function billingAddress(): ?ShopperAddress
    {
        $id = $this->validated('billing_address_id');

        return $id ? $this->address($id) : null;
    }

    public function paymentChoice(): ?PaymentChoice
    {
        $value = $this->validated('payment_method');

        return $value ? PaymentChoice::from($value) : null;
    }

    private function address(string $uuid): ShopperAddress
    {
        return ShopperAddress::query()
            ->where('shopper_account_id', $this->user()->id)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }
}
