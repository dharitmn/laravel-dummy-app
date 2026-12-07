<?php

namespace Tests\Feature\Payment;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Models\CouponUsage;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Notifications\OrderPlacedNotification;
use App\Modules\Payment\Gateways\FakeGateway;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Services\PaymentService;
use App\Modules\Payment\Services\RefundService;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shipping\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 4 task 4.6: online payment with the fake gateway (decision D3). The client never
 * decides whether an order is paid: the server checks the signature and asks the gateway.
 */
class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private ShopperAccount $shopper;

    private ShopperAddress $address;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingsSeeder::class);
        app(SettingsService::class)->update(['store.state_code' => '24']);
        config(['shop.payment_gateway' => 'fake', 'shop.payment_window_minutes' => 30]);
        Notification::fake();

        $this->shopper = ShopperAccount::factory()->create();
        $this->address = ShopperAddress::factory()->for($this->shopper, 'shopper')->inState('24')->create();
        ShippingMethod::query()->create(['name' => 'Standard', 'code' => 'standard', 'rate' => '50.00']);

        $hsn = HsnCode::factory()->create(['gst_rate' => '18.00']);
        $this->variant = Product::factory()->published()->withVariant(['price' => '590.00'])
            ->create(['hsn_code_id' => $hsn->id])->variants()->sole();
        app(StockService::class)->adjust($this->variant, 10, AdjustmentReason::Received);
    }

    /** Places an online order for 2 × ₹590 + ₹50 shipping = ₹1,230.00. */
    private function placeOrder(array $extra = []): Order
    {
        [$cart] = app(CartService::class)->findOrCreate($this->shopper, null);
        app(CartService::class)->add($cart, $this->variant, 2);

        $id = $this->actingAsShopperToken($this->shopper)
            ->withHeaders(['Idempotency-Key' => 'pay-test-'.uniqid()])
            ->postJson('/api/v1/checkout', array_merge([
                'shipping_address_id' => $this->address->uuid,
                'shipping_method' => 'standard',
                'payment_method' => 'online',
            ], $extra))
            ->assertCreated()
            ->json('data.id');

        return Order::query()->where('uuid', $id)->sole();
    }

    private function intent(Order $order): array
    {
        return $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])
            ->assertOk()
            ->json('data');
    }

    private function verify(Order $order, string $gatewayOrderId, array $paid)
    {
        return $this->actingAsShopperToken($this->shopper)->postJson('/api/v1/payments/verify', [
            'order_id' => $order->uuid,
            'gateway_order_id' => $gatewayOrderId,
            'gateway_payment_id' => $paid['payment_id'],
            'signature' => $paid['signature'],
        ]);
    }

    private function webhook(string $event, array $payment, ?string $eventId = null)
    {
        $hook = FakeGateway::webhook($event, $payment);

        return $this->call('POST', '/api/v1/payments/webhook/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $hook['signature'],
            'HTTP_X_RAZORPAY_EVENT_ID' => $eventId ?? 'evt_'.uniqid(),
        ], $hook['body']);
    }

    private function stock(): array
    {
        $inventory = app(StockService::class)->find($this->variant);

        return [$inventory->on_hand, $inventory->reserved];
    }

    public function test_the_intent_uses_the_server_amount_and_is_reused(): void
    {
        $order = $this->placeOrder();

        $intent = $this->intent($order);

        $this->assertSame('fake', $intent['gateway']);
        $this->assertSame('fake_key', $intent['key_id']);
        $this->assertSame(123000, $intent['amount']);
        $this->assertSame('INR', $intent['currency']);
        $this->assertSame($order->number, $intent['order_number']);
        $this->assertSame($intent['gateway_order_id'], $this->intent($order)['gateway_order_id']);
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_a_verified_payment_confirms_the_order_and_sells_the_reserved_stock(): void
    {
        $order = $this->placeOrder();
        $this->assertSame([10, 2], $this->stock());
        $intent = $this->intent($order);

        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);

        $this->verify($order, $intent['gateway_order_id'], $paid)
            ->assertOk()
            ->assertJsonPath('message', 'Payment received. Your order is confirmed.')
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_status', 'paid');

        $this->assertSame([8, 0], $this->stock());
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::Sale)->count());
        $payment = Payment::query()->sole();
        $this->assertSame([Payment::CAPTURED, $paid['payment_id'], 'upi'], [$payment->status, $payment->gateway_payment_id, $payment->method]);
        Notification::assertSentTo($this->shopper, OrderPlacedNotification::class);

        // Verifying again (a retry from the app) changes nothing.
        $this->verify($order, $intent['gateway_order_id'], $paid)->assertOk();
        $this->assertSame([8, 0], $this->stock());
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::Sale)->count());
    }

    public function test_a_wrong_signature_is_refused(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);

        $this->verify($order, $intent['gateway_order_id'], ['payment_id' => $paid['payment_id'], 'signature' => str_repeat('a', 64)])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Payment verification failed.');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame([10, 2], $this->stock());
    }

    public function test_the_status_comes_from_the_gateway_not_the_client(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);

        // A correctly signed payment that failed at the gateway does not confirm the order.
        $failed = FakeGateway::simulatePayment($intent['gateway_order_id'], 'failed');
        $this->verify($order, $intent['gateway_order_id'], $failed)
            ->assertOk()
            ->assertJsonPath('message', 'Payment not completed.')
            ->assertJsonPath('data.status', 'pending_payment');
        $this->assertSame(Payment::FAILED, Payment::query()->sole()->status);

        // Nor does a payment captured for less than the order total.
        $short = FakeGateway::simulatePayment($intent['gateway_order_id'], 'captured', 100);
        $this->verify($order, $intent['gateway_order_id'], $short)->assertOk()->assertJsonPath('data.status', 'pending_payment');
        $this->assertSame('AMOUNT_MISMATCH', Payment::query()->sole()->error_code);

        // The shopper can still pay properly afterwards.
        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);
        $this->verify($order, $intent['gateway_order_id'], $paid)->assertOk()->assertJsonPath('data.status', 'confirmed');
    }

    public function test_only_the_owner_can_pay_and_only_pending_online_orders(): void
    {
        $order = $this->placeOrder();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])->assertUnauthorized();

        $this->actingAsShopperToken(ShopperAccount::factory()->create())
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])
            ->assertNotFound();

        $cod = $this->placeOrder(['payment_method' => 'cod']);
        $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $cod->uuid])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This order is paid on delivery.');
    }

    public function test_a_capture_webhook_confirms_the_order_once(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);

        $this->webhook('payment.captured', $paid['payment'], 'evt_1')->assertOk()->assertJsonPath('message', 'Received.');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        // Razorpay redelivers: the ledger ignores the same event id.
        $this->webhook('payment.captured', $paid['payment'], 'evt_1')->assertOk()->assertJsonPath('message', 'Already received.');
        // A different event about the same payment (order.paid) is processed but changes nothing.
        $this->webhook('order.paid', $paid['payment'], 'evt_2')->assertOk();

        $this->assertSame(2, PaymentWebhookEvent::query()->whereNotNull('processed_at')->count());
        $this->assertSame([8, 0], $this->stock());
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::Sale)->count());
        Notification::assertSentToTimes($this->shopper, OrderPlacedNotification::class, 1);
    }

    public function test_a_webhook_with_a_bad_signature_is_rejected(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);
        $hook = FakeGateway::webhook('payment.captured', $paid['payment']);

        $this->call('POST', '/api/v1/payments/webhook/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $hook['body'], 'wrong-secret'),
        ], $hook['body'])->assertStatus(400);

        $this->postJson('/api/v1/payments/webhook/unknown', [])->assertNotFound();

        $this->assertSame(0, PaymentWebhookEvent::query()->count());
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_a_late_failure_event_does_not_undo_a_capture(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);

        $this->webhook('payment.captured', $paid['payment'])->assertOk();
        $this->webhook('payment.failed', array_merge($paid['payment'], ['status' => 'failed']))->assertOk();

        $this->assertSame(Payment::CAPTURED, Payment::query()->sole()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_unpaid_orders_expire_and_release_stock_and_coupon(): void
    {
        Coupon::factory()->create(['code' => 'TENOFF']);
        $order = $this->placeOrder(['coupon_code' => 'TENOFF']);
        $this->intent($order);
        $this->assertSame(1, CouponUsage::query()->count());

        $this->artisan('orders:expire-unpaid')->assertExitCode(0);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        $this->travel(31)->minutes();
        $this->artisan('orders:expire-unpaid')->expectsOutput('1 unpaid orders expired.')->assertExitCode(0);

        $order->refresh();
        $this->assertSame([OrderStatus::PaymentFailed, PaymentStatus::Failed], [$order->status, $order->payment_status]);
        $this->assertSame([10, 0], $this->stock());
        $this->assertSame(0, CouponUsage::query()->count());

        $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])
            ->assertUnprocessable();
    }

    public function test_expiry_asks_the_gateway_first_so_a_missed_webhook_still_confirms(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        FakeGateway::simulatePayment($intent['gateway_order_id']); // no webhook, no verify

        $this->travel(31)->minutes();
        $this->assertSame(0, app(PaymentService::class)->expireOverdue());

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame([8, 0], $this->stock());
    }

    public function test_a_payment_after_expiry_is_refunded_automatically(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $this->travel(31)->minutes();
        app(PaymentService::class)->expireOverdue();

        $paid = FakeGateway::simulatePayment($intent['gateway_order_id']);
        $this->webhook('payment.captured', $paid['payment'])->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::PaymentFailed, $order->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame('1230.00', $order->refunded_total);
        $this->assertSame([10, 0], $this->stock());

        $refund = Refund::query()->sole();
        $this->assertSame([Refund::PROCESSED, '1230.00'], [$refund->status, $refund->amount]);
        $this->assertSame(Payment::REFUNDED, Payment::query()->sole()->status);

        // The same event again, or another one, does not refund twice.
        $this->webhook('order.paid', $paid['payment'])->assertOk();
        $this->assertSame(1, Refund::query()->count());
    }

    public function test_a_second_payment_for_a_paid_order_is_refunded(): void
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $first = FakeGateway::simulatePayment($intent['gateway_order_id']);
        $this->verify($order, $intent['gateway_order_id'], $first)->assertOk();

        $second = FakeGateway::simulatePayment($intent['gateway_order_id']);
        $this->webhook('payment.captured', $second['payment'])->assertOk();

        $this->assertSame(2, Payment::query()->count());
        $this->assertSame($second['payment_id'], Refund::query()->sole()->payment->gateway_payment_id);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
        $this->assertSame([8, 0], $this->stock());
    }

    private function paidOrder(): Payment
    {
        $order = $this->placeOrder();
        $intent = $this->intent($order);
        $this->verify($order, $intent['gateway_order_id'], FakeGateway::simulatePayment($intent['gateway_order_id']))->assertOk();

        return Payment::query()->sole();
    }

    public function test_a_refund_with_the_same_key_is_made_once(): void
    {
        $payment = $this->paidOrder();
        $refunds = app(RefundService::class);

        $first = $refunds->refund($payment, 20000, 'Damaged', idempotencyKey: 'refund-key-1');
        $again = $refunds->refund($payment, 20000, 'Damaged', idempotencyKey: 'refund-key-1');

        $this->assertTrue($first->is($again));
        $this->assertSame(1, Refund::query()->count());
        $this->assertSame(Refund::PROCESSED, $first->status);
        $this->assertSame(Payment::PARTIALLY_REFUNDED, $payment->fresh()->status);
        $order = Order::query()->sole();
        $this->assertSame(['200.00', PaymentStatus::PartiallyRefunded], [$order->refunded_total, $order->payment_status]);

        $refunds->refund($payment, 103000, 'Rest');
        $this->assertSame(Payment::REFUNDED, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
    }

    public function test_a_refund_cannot_exceed_what_is_left(): void
    {
        $payment = $this->paidOrder();
        app(RefundService::class)->refund($payment, 113000, 'Partial');

        $this->expectException(PaymentRuleViolation::class);
        $this->expectExceptionMessage('at most ₹100.00');

        app(RefundService::class)->refund($payment, 10001, 'Too much');
    }
}
