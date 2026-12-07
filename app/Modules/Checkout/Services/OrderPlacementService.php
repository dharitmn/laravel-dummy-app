<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Services;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Checkout\Exceptions\CheckoutRuleViolation;
use App\Modules\Checkout\Support\Quote;
use App\Modules\Checkout\Support\QuoteLine;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Services\CouponService;
use App\Modules\Order\Enums\FulfilmentStatus;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderAddress;
use App\Modules\Order\Models\OrderStatusHistory;
use App\Modules\Order\Notifications\OrderPlacedNotification;
use App\Modules\Order\Services\OrderHistory;
use App\Modules\Order\Services\OrderNumberGenerator;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns the shopper's cart into an order (decision A7):
 * - the same Idempotency-Key returns the first order instead of a second one;
 * - the cart row is locked so one shopper's checkouts run one at a time;
 * - prices, coupon, shipping and GST are computed again here, never taken from the client;
 * - inventory rows are locked in a fixed order and checked again: cash on delivery sells
 *   the stock, online payment reserves it until shop.payment_window_minutes pass;
 * - the coupon use is recorded under a lock on the coupon row;
 * - the cart is emptied. Everything happens in one transaction.
 */
class OrderPlacementService
{
    use DetectsConcurrencyErrors;

    /** Razorpay's smallest order amount is ₹1.00 (100 paise). */
    public const MIN_ONLINE_AMOUNT = 100;

    public function __construct(
        protected CartService $carts,
        protected PricingService $pricing,
        protected StockService $stock,
        protected CouponService $coupons,
        protected OrderNumberGenerator $numbers,
        protected OrderHistory $history,
    ) {
    }

    /**
     * @param  array{shipping_address: ShopperAddress, billing_address: ?ShopperAddress, shipping_method: string, coupon_code: ?string, payment: PaymentChoice}  $input
     * @param  array<string, mixed>  $fingerprint  the request body, to detect a key reused for a different checkout
     * @return array{order: Order, created: bool}
     */
    public function place(ShopperAccount $shopper, array $input, string $idempotencyKey, array $fingerprint): array
    {
        $hash = self::hash($fingerprint);

        if ($existing = $this->findByKey($shopper, $idempotencyKey)) {
            return $this->replay($existing, $hash);
        }

        try {
            $result = DB::transaction(function () use ($shopper, $input, $idempotencyKey, $hash) {
                $cart = Cart::query()->where('shopper_account_id', $shopper->id)->lockForUpdate()->first();

                // A request with the same key may have committed while this one waited.
                if ($existing = $this->findByKey($shopper, $idempotencyKey)) {
                    return $this->replay($existing, $hash);
                }

                if ($cart === null) {
                    throw new CheckoutRuleViolation('Your cart is empty.');
                }

                $quote = $this->pricing->quote(
                    $shopper,
                    $this->carts->lines($cart),
                    $input['shipping_address'],
                    $input['billing_address'],
                    $input['shipping_method'],
                    $input['coupon_code'],
                    $input['payment'],
                    lockCoupon: true,
                    currency: $cart->currency,
                );

                $online = $input['payment'] === PaymentChoice::Online;

                if ($online && $quote->grandTotal() < self::MIN_ONLINE_AMOUNT) {
                    throw new CheckoutRuleViolation('Online payment needs an order total of at least ₹1.00.');
                }

                $order = $this->createOrder($shopper, $quote, $online, $idempotencyKey, $hash);

                $quantities = $order->stockQuantities();
                $online ? $this->stock->reserve($quantities, $order) : $this->stock->sell($quantities, $order);

                if ($quote->coupon !== null) {
                    $this->coupons->redeem($quote->coupon, $shopper, $order->id, $quote->discount);
                }

                $this->history->record($order, null, $order->status, OrderStatusHistory::ACTOR_SHOPPER, note: 'Order placed.');
                $cart->items()->delete();

                return ['order' => $order, 'created' => true];
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            // Two requests with the same key raced past the first check.
            $existing = $this->findByKey($shopper, $idempotencyKey) ?? throw $e;

            return $this->replay($existing, $hash);
        } catch (DeadlockException|QueryException $e) {
            // Another checkout held the stock rows too long (lock wait timeout or deadlock).
            // Nothing was saved; the same Idempotency-Key can be sent again safely.
            if (! $e instanceof DeadlockException && ! $this->causedByConcurrencyError($e)) {
                throw $e;
            }

            Log::warning('Checkout gave up waiting for a lock.', ['shopper' => $shopper->id, 'error' => $e->getMessage()]);

            throw new CheckoutRuleViolation('Many people are checking out right now. Please try again in a moment.');
        }

        if ($result['created'] && $result['order']->isCashOnDelivery()) {
            $shopper->notify(new OrderPlacedNotification($result['order']->id));
        }

        return $result;
    }

    public static function hash(array $fingerprint): string
    {
        ksort($fingerprint);

        return hash('sha256', json_encode($fingerprint, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function findByKey(ShopperAccount $shopper, string $key): ?Order
    {
        return Order::query()->where('shopper_account_id', $shopper->id)->where('idempotency_key', $key)->first();
    }

    /**
     * @return array{order: Order, created: bool}
     */
    private function replay(Order $order, string $hash): array
    {
        if (! hash_equals($order->request_hash, $hash)) {
            throw new CheckoutRuleViolation('This Idempotency-Key was already used for a different checkout. Send a new key.');
        }

        return ['order' => $order, 'created' => false];
    }

    private function createOrder(ShopperAccount $shopper, Quote $quote, bool $online, string $key, string $hash): Order
    {
        $m = fn (int $paise) => Quote::money($paise);

        /** @var Order $order */
        $order = Order::query()->create([
            'number' => $this->numbers->next(),
            'shopper_account_id' => $shopper->id,
            'status' => $online ? OrderStatus::PendingPayment : OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Pending,
            'fulfilment_status' => FulfilmentStatus::Unfulfilled,
            'payment_method' => $online ? (string) config('shop.payment_gateway') : 'cod',
            'currency' => $quote->currency,
            'subtotal' => $m($quote->subtotal()),
            'discount_total' => $m($quote->discount),
            'shipping_total' => $m($quote->shippingCharge),
            'taxable_total' => $m($quote->taxableTotal()),
            'cgst_total' => $m($quote->cgstTotal()),
            'sgst_total' => $m($quote->sgstTotal()),
            'igst_total' => $m($quote->igstTotal()),
            'tax_total' => $m($quote->taxTotal()),
            'grand_total' => $m($quote->grandTotal()),
            'supply_type' => $quote->supplyType,
            'place_of_supply_state_code' => $quote->placeOfSupply,
            'seller_state_code' => app(TaxService::class)->sellerStateCode(),
            'prices_include_gst' => $quote->pricesIncludeGst,
            'shipping_method_id' => $quote->shippingMethod->id,
            'shipping_method_code' => $quote->shippingMethod->code,
            'shipping_method_name' => $quote->shippingMethod->name,
            'shipping_gst_rate' => $quote->shippingTax->rate,
            'shipping_tax' => $m($quote->shippingTax->tax()),
            'coupon_id' => $quote->coupon?->id,
            'coupon_code' => $quote->coupon?->code,
            'idempotency_key' => $key,
            'request_hash' => $hash,
            'reservation_expires_at' => $online ? now()->addMinutes(max(1, (int) config('shop.payment_window_minutes'))) : null,
            'placed_at' => now(),
        ]);

        $order->items()->createMany(array_map(fn (QuoteLine $line) => [
            'product_id' => $line->variant->product_id,
            'variant_id' => $line->variant->id,
            'product_name' => $line->variant->product->name,
            'variant_label' => $line->variant->label(),
            'sku' => $line->variant->sku,
            'hsn_code' => $line->variant->product->hsnCode->code,
            'gst_rate' => $line->tax->rate,
            'quantity' => $line->quantity,
            'unit_price' => $m($line->unitPrice),
            'subtotal' => $m($line->subtotal),
            'discount' => $m($line->discount),
            'taxable_value' => $m($line->tax->taxable),
            'cgst_amount' => $m($line->tax->cgst),
            'sgst_amount' => $m($line->tax->sgst),
            'igst_amount' => $m($line->tax->igst),
            'line_total' => $m($line->total()),
        ], $quote->lines));

        foreach ([OrderAddress::SHIPPING => $quote->shippingAddress, OrderAddress::BILLING => $quote->billingAddress] as $type => $address) {
            $order->addresses()->create([
                'type' => $type,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'line1' => $address->line1,
                'line2' => $address->line2,
                'landmark' => $address->landmark,
                'city' => $address->city,
                'state_code' => $address->state_code,
                'state_name' => $address->stateName(),
                'postal_code' => $address->postal_code,
                'country' => $address->country,
                'gstin' => $address->gstin,
            ]);
        }

        return $order->load('items');
    }
}
