<?php

namespace Tests\Feature\Order;

use App\Models\User;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Models\CouponUsage;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Notifications\OrderStatusNotification;
use App\Modules\Payment\Gateways\FakeGateway;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 4 task 4.7: cancellation, fulfilment, delivery, returns and refunds, for shoppers
 * and staff.
 */
class OrderLifecycleTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();
    }

    private ?User $manager = null;

    private function asManager()
    {
        return $this->actingAsStaffToken($this->manager ??= $this->withRole('order-manager'));
    }

    private function move(Order $order, string $status, array $extra = [])
    {
        return $this->asManager()->postJson("/api/v1/admin/orders/{$order->uuid}/status", ['status' => $status] + $extra);
    }

    private function shopperCancel(Order $order, ?string $reason = 'Changed my mind')
    {
        return $this->actingAsShopperToken($this->shopper)->postJson("/api/v1/orders/{$order->uuid}/cancel", ['reason' => $reason]);
    }

    public function test_a_shopper_cancels_a_cash_on_delivery_order(): void
    {
        Coupon::factory()->create(['code' => 'TENOFF']);
        $order = $this->placeOrder('cod', ['coupon_code' => 'TENOFF']);
        $this->assertSame([8, 0], $this->stock());

        $this->shopperCancel($order)
            ->assertOk()
            ->assertJsonPath('message', 'Order cancelled.')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'voided')
            ->assertJsonPath('data.can_cancel', false);

        $this->assertSame([10, 0], $this->stock());
        $this->assertSame(2, StockMovement::query()->where('type', StockMovementType::Cancellation)->sole()->quantity);
        $this->assertSame(0, CouponUsage::query()->count());
        $this->assertSame('Changed my mind', $order->fresh()->cancellation_reason);
        Notification::assertSentTo($this->shopper, OrderStatusNotification::class, fn ($n) => $n->status === 'cancelled');

        $this->shopperCancel($order)->assertUnprocessable()->assertJsonPath('message', 'This order is already cancelled.');
    }

    public function test_cancelling_an_unpaid_online_order_releases_the_reservation(): void
    {
        $order = $this->placeOrder('online');
        $this->assertSame([10, 2], $this->stock());

        $this->shopperCancel($order, null)->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame([10, 0], $this->stock());
        $this->assertSame('Cancelled by the customer.', $order->fresh()->cancellation_reason);
    }

    public function test_a_payment_arriving_after_cancellation_is_refunded(): void
    {
        $order = $this->placeOrder('online');
        $gatewayOrderId = $this->actingAsShopperToken($this->shopper)
            ->postJson('/api/v1/payments/intent', ['order_id' => $order->uuid])->json('data.gateway_order_id');
        $this->shopperCancel($order)->assertOk();

        $paid = FakeGateway::simulatePayment($gatewayOrderId);
        $hook = FakeGateway::webhook('payment.captured', $paid['payment']);
        $this->call('POST', '/api/v1/payments/webhook/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $hook['signature'],
        ], $hook['body'])->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
        $this->assertSame([10, 0], $this->stock());
        $this->assertSame(Refund::PROCESSED, Refund::query()->sole()->status);
    }

    public function test_cancelling_a_paid_order_refunds_it_in_full(): void
    {
        $order = $this->placePaidOrder();
        $this->assertSame([8, 0], $this->stock());

        $this->shopperCancel($order)
            ->assertOk()
            ->assertJsonPath('message', 'Order cancelled. Your refund has been started.')
            ->assertJsonPath('data.payment_status', 'refunded')
            ->assertJsonPath('data.refunded_total', '1230.00');

        $this->assertSame([10, 0], $this->stock());
        $refund = Refund::query()->sole();
        $this->assertSame(['1230.00', 'cancel-'.Payment::query()->sole()->uuid], [$refund->amount, $refund->idempotency_key]);
    }

    public function test_the_shopper_cannot_cancel_a_packed_order_or_someone_elses(): void
    {
        $order = $this->placeOrder();
        $this->move($order, 'packed')->assertOk();

        $this->shopperCancel($order)->assertUnprocessable()
            ->assertJsonPath('message', 'This order can no longer be cancelled. Contact us if you need help.');

        $other = $this->placeOrder();
        $this->actingAsShopperToken(\App\Modules\Account\Models\ShopperAccount::factory()->create())
            ->postJson("/api/v1/orders/{$other->uuid}/cancel")
            ->assertNotFound();
        $this->assertSame(OrderStatus::Confirmed, $other->fresh()->status);
    }

    public function test_staff_fulfil_a_cash_on_delivery_order_and_delivery_records_the_cash(): void
    {
        $order = $this->placeOrder();

        $this->move($order, 'processing')->assertOk()->assertJsonPath('data.status', 'processing');
        $this->move($order, 'packed')->assertOk()->assertJsonPath('data.fulfilment_status', 'packed');
        $this->move($order, 'shipped', ['carrier' => 'Delhivery', 'tracking_number' => 'DL123', 'tracking_url' => 'https://track.example.com/DL123'])
            ->assertOk()
            ->assertJsonPath('message', "Order {$order->number} is now Shipped.")
            ->assertJsonPath('data.shipment.tracking_number', 'DL123')
            ->assertJsonPath('data.next_statuses', ['out_for_delivery', 'delivered', 'returned']);
        $this->move($order, 'out_for_delivery')->assertOk();
        $this->move($order, 'delivered')
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.fulfilment_status', 'delivered')
            ->assertJsonPath('data.payments.0.gateway', 'cod')
            ->assertJsonPath('data.payments.0.amount', '1230.00');

        $order->refresh();
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->shipment->delivered_at);
        $this->assertSame([8, 0], $this->stock());
        $this->assertSame(6, $order->histories()->count());
        Notification::assertSentTo($this->shopper, OrderStatusNotification::class, fn ($n) => $n->status === 'shipped');
        Notification::assertSentTo($this->shopper, OrderStatusNotification::class, fn ($n) => $n->status === 'delivered');
    }

    public function test_status_changes_must_follow_the_lifecycle(): void
    {
        $order = $this->placeOrder();

        $this->move($order, 'delivered')->assertUnprocessable()
            ->assertJsonPath('message', 'An order that is confirmed cannot be moved to delivered.');
        $this->move($order, 'payment_failed')->assertUnprocessable()->assertJsonValidationErrors('status');

        $unpaid = $this->placeOrder('online');
        $this->move($unpaid, 'shipped')->assertUnprocessable();

        $this->move($order, 'shipped')->assertOk();
        $this->asManager()->postJson("/api/v1/admin/orders/{$order->uuid}/cancel", ['reason' => 'Too late'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'An order that is shipped cannot be cancelled.');
    }

    public function test_a_return_restocks_and_refunds_a_paid_order(): void
    {
        $order = $this->placePaidOrder();
        $this->move($order, 'shipped')->assertOk();
        $this->move($order, 'delivered')->assertOk();

        $this->asManager()->postJson("/api/v1/admin/orders/{$order->uuid}/return", ['note' => 'Wrong size'])
            ->assertOk()
            ->assertJsonPath('data.status', 'returned')
            ->assertJsonPath('data.payment_status', 'refunded')
            ->assertJsonPath('data.refunds.0.amount', '1230.00');

        $this->assertSame([10, 0], $this->stock());
        $this->assertSame(2, StockMovement::query()->where('type', StockMovementType::Return)->sole()->quantity);
    }

    public function test_a_return_can_skip_restock_and_refund(): void
    {
        $order = $this->placeOrder();
        $this->move($order, 'shipped')->assertOk();

        $this->asManager()->postJson("/api/v1/admin/orders/{$order->uuid}/return", ['restock' => false, 'refund' => false])
            ->assertOk()
            ->assertJsonPath('data.status', 'returned')
            ->assertJsonPath('data.payment_status', 'voided'); // cash never collected

        $this->assertSame([8, 0], $this->stock());
        $this->assertSame(0, StockMovement::query()->where('type', StockMovementType::Return)->count());
    }

    public function test_staff_refunds_are_partial_and_idempotent(): void
    {
        $order = $this->placePaidOrder();
        $refund = fn (string $amount, string $key) => $this->asManager()
            ->withHeaders(['Idempotency-Key' => $key])
            ->postJson("/api/v1/admin/orders/{$order->uuid}/refunds", ['amount' => $amount, 'reason' => 'Goodwill']);

        $refund('200.00', 'refund-0001')->assertCreated()->assertJsonPath('message', 'Refund processed.')
            ->assertJsonPath('data.payment_status', 'partially_refunded')
            ->assertJsonPath('data.refunded_total', '200.00');
        $refund('200.00', 'refund-0001')->assertCreated();
        $this->assertSame(1, Refund::query()->count());

        $refund('1030.01', 'refund-0002')->assertUnprocessable();
        // A long key still fits refunds.idempotency_key (64 characters on MySQL).
        $refund('1030.00', str_repeat('k', 100))->assertCreated()->assertJsonPath('data.payment_status', 'refunded');
        $this->assertLessThanOrEqual(64, Refund::query()->max(\Illuminate\Support\Facades\DB::raw('length(idempotency_key)')));

        $this->flushHeaders()->asManager()->postJson("/api/v1/admin/orders/{$order->uuid}/refunds", ['amount' => '1', 'reason' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');

        $cod = $this->placeOrder();
        $this->asManager()->withHeaders(['Idempotency-Key' => 'refund-0004'])
            ->postJson("/api/v1/admin/orders/{$cod->uuid}/refunds", ['amount' => '10', 'reason' => 'x'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This order has no online payment that can be refunded.');
    }

    public function test_order_permissions(): void
    {
        $order = $this->placeOrder();
        $url = "/api/v1/admin/orders/{$order->uuid}";

        $this->actingAsStaffToken($this->withRole('support'))->getJson($url)->assertOk()
            ->assertJsonPath('data.customer.email', $this->shopper->email);
        $this->actingAsStaffToken($this->withRole('support'))->postJson("{$url}/status", ['status' => 'processing'])->assertForbidden();
        $this->actingAsStaffToken($this->withRole('support'))->postJson("{$url}/cancel", ['reason' => 'x'])->assertForbidden();
        $this->actingAsStaffToken($this->withRole('product-manager'))->getJson($url)->assertForbidden();
        $this->actingAsStaffToken($this->withRole('product-manager'))->getJson('/api/v1/admin/orders')->assertForbidden();
        $this->actingAsShopperToken($this->shopper)->getJson($url)->assertForbidden();

        $this->actingAsStaffToken($this->admin())->getJson('/api/v1/admin/orders/'.\Illuminate\Support\Str::uuid())->assertNotFound();
    }

    public function test_staff_list_and_filter_orders(): void
    {
        $cod = $this->placeOrder();
        $online = $this->placeOrder('online');

        $this->asManager()->getJson('/api/v1/admin/orders')->assertOk()->assertJsonCount(2, 'data');
        $this->asManager()->getJson('/api/v1/admin/orders?payment_method=cod')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $cod->uuid);
        $this->asManager()->getJson('/api/v1/admin/orders?status=pending_payment')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $online->uuid);
        $this->asManager()->getJson('/api/v1/admin/orders?search='.urlencode($online->number))->assertOk()
            ->assertJsonCount(1, 'data');
        $this->asManager()->getJson('/api/v1/admin/orders?search='.urlencode($this->shopper->email))->assertOk()
            ->assertJsonCount(2, 'data');
        $this->asManager()->getJson('/api/v1/admin/orders?status=nope')->assertUnprocessable();
    }
}
