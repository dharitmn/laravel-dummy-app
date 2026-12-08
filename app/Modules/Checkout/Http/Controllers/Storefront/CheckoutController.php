<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\ShopperAddressRequest;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Account\Services\AddressService;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\CartLine;
use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Checkout\Http\Requests\Api\CheckoutRequest;
use App\Modules\Checkout\Services\OrderPlacementService;
use App\Modules\Checkout\Services\PricingService;
use App\Modules\Checkout\Support\Quote;
use App\Modules\Order\Http\Controllers\Api\ShopperOrderController;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Storefront website checkout (decision D10), for signed-in shoppers (guard "customer").
 * The page is a plain form: changing the address, shipping method or coupon reloads it with
 * a fresh server-side quote. Placing the order goes through OrderPlacementService, the same
 * service as POST /api/v1/checkout, with an idempotency key issued with the page so a double
 * submit returns the first order. Totals shown or posted by the browser are never trusted.
 */
class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
        protected OrderPlacementService $placement,
    ) {
    }

    public function show(Request $request): View|RedirectResponse
    {
        /** @var ShopperAccount $shopper */
        $shopper = $request->user();
        $lines = $this->carts->lines($this->carts->find($shopper, null));

        if ($lines->isEmpty()) {
            return redirect()->route('shop.cart')->with('error', 'Your cart is empty.');
        }

        if ($lines->contains(fn (CartLine $line) => ! $line->isPurchasable())) {
            return redirect()->route('shop.cart')->with('error', 'Some items in your cart need attention before you check out.');
        }

        $addresses = ShopperAddress::query()->where('shopper_account_id', $shopper->id)
            ->orderByDesc('is_default_shipping')->orderBy('id')->get();
        $address = $this->pick($addresses, $request->query('address'))
            ?? $addresses->firstWhere('is_default_shipping', true) ?? $addresses->first();
        $billing = $this->pick($addresses, $request->query('billing'));

        $options = $address ? $this->pricing->shippingOptions($lines, $address) : collect();
        $method = $options->first(fn (array $o) => $o['method']->code === $request->query('shipping'))
            ?? $options->first();

        $coupon = is_string($request->query('coupon')) ? Str::limit(trim($request->query('coupon')), 40, '') : null;
        [$quote, $quoteError, $couponError] = $method
            ? $this->quote($shopper, $lines, $address, $billing, $method['method']->code, $coupon)
            : [null, null, null];

        $payment = PaymentChoice::tryFrom((string) $request->query('payment')) ?? PaymentChoice::Online;
        if ($payment === PaymentChoice::Cod && ! ($quote?->codAvailable ?? false)) {
            $payment = PaymentChoice::Online;
        }

        return view('shop.checkout.show', [
            'addresses' => $addresses,
            'address' => $address,
            'billing' => $billing,
            'options' => $options,
            'method' => $method,
            'coupon' => $couponError ? null : $coupon,
            'couponInput' => $coupon,
            'quote' => $quote?->toArray(),
            'codAvailable' => (bool) $quote?->codAvailable,
            'payment' => $payment,
            'quoteError' => $quoteError,
            'couponError' => $couponError,
            'states' => config('india.gst_states'),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function storeAddress(ShopperAddressRequest $request, AddressService $addresses): RedirectResponse
    {
        $address = $addresses->create($request->user(), $request->validated());

        return redirect()->route('shop.checkout', ['address' => $address->uuid])->with('success', 'Address saved.');
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $key = (string) $request->input('idempotency_key', '');

        if (! preg_match('/^[A-Za-z0-9_.:-]{8,100}$/', $key)) {
            throw ValidationException::withMessages(['idempotency_key' => ['Reload the checkout page and try again.']]);
        }

        ['order' => $order] = $this->placement->place(
            $request->user(),
            [
                'shipping_address' => $request->shippingAddress(),
                'billing_address' => $request->billingAddress(),
                'shipping_method' => $request->validated('shipping_method'),
                'coupon_code' => $request->validated('coupon_code'),
                'payment' => $request->paymentChoice(),
            ],
            $key,
            $request->validated(),
        );

        return $order->isCashOnDelivery()
            ? redirect()->route('shop.checkout.complete', $order->uuid)->with('success', 'Order placed.')
            : redirect()->route('shop.checkout.pay', $order->uuid);
    }

    public function complete(Request $request, string $order): View
    {
        $model = ShopperOrderController::findOwn($request, $order)->load(['items', 'addresses', 'histories']);

        return view('shop.checkout.complete', [
            'order' => (new OrderResource($model))->resolve($request),
            'awaitingPayment' => ! $model->isCashOnDelivery() && $model->payment_status->value === 'pending'
                && $model->status->value === 'pending_payment',
        ]);
    }

    /**
     * A quote with the coupon, or without it when the coupon is refused (so the page still
     * shows totals and the coupon's error). Returns [quote, general error, coupon error].
     *
     * @param  Collection<int, CartLine>  $lines
     * @return array{0: ?Quote, 1: ?string, 2: ?string}
     */
    private function quote(ShopperAccount $shopper, Collection $lines, ShopperAddress $address, ?ShopperAddress $billing, string $method, ?string $coupon): array
    {
        $run = fn (?string $code) => $this->pricing->quote(
            $shopper, $lines, $address, $billing, $method, $code, currency: $this->carts->currency(),
        );

        try {
            return [$run($coupon), null, null];
        } catch (BusinessRuleViolation $e) {
            if (! filled($coupon)) {
                return [null, $e->getMessage(), null];
            }

            try {
                return [$run(null), null, $e->getMessage()];
            } catch (BusinessRuleViolation $again) {
                return [null, $again->getMessage(), null];
            }
        }
    }

    /**
     * @param  Collection<int, ShopperAddress>  $addresses
     */
    private function pick(Collection $addresses, mixed $uuid): ?ShopperAddress
    {
        return is_string($uuid) ? $addresses->firstWhere('uuid', $uuid) : null;
    }
}
