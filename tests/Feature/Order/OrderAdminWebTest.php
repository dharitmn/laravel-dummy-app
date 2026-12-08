<?php

namespace Tests\Feature\Order;

use App\Livewire\Sales\OrdersTable;
use App\Models\User;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\Refund;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.1: the admin orders list and order page call the same services as the
 * staff API.
 */
class OrderAdminWebTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();
    }

    /** Switches from the shopper API token used to place orders to a staff web session. */
    private function asStaff(User $user): static
    {
        // Headers set while placing orders (Idempotency-Key) persist between test requests.
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->actingAs($user, 'web');
    }

    public function test_the_orders_list_needs_orders_view(): void
    {
        $order = $this->placeOrder('cod');

        $this->asStaff($this->withRole('product-manager'))->get('/admin/orders')->assertForbidden();
        $this->asStaff($this->withRole('support'))->get('/admin/orders')
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee('Confirmed');
    }

    public function test_the_orders_table_filters_by_status_payment_and_search(): void
    {
        $cod = $this->placeOrder('cod');
        $online = $this->placeOrder('online');
        $this->asStaff($this->withRole('support'));

        Livewire::test(OrdersTable::class)
            ->assertSee($cod->number)->assertSee($online->number)
            ->set('status', 'pending_payment')
            ->assertDontSee($cod->number)->assertSee($online->number)
            ->set('status', '')
            ->set('paymentMethod', 'cod')
            ->assertSee($cod->number)->assertDontSee($online->number)
            ->set('paymentMethod', '')
            ->set('search', $online->number)
            ->assertDontSee($cod->number)->assertSee($online->number)
            ->set('search', '')
            ->set('status', 'not-a-status')
            ->assertSee($cod->number)->assertSee($online->number);
    }

    public function test_support_sees_the_order_but_no_actions(): void
    {
        $order = $this->placeOrder('cod');

        $this->asStaff($this->withRole('support'))->get("/admin/orders/{$order->uuid}")
            ->assertOk()
            ->assertSee($order->number)
            ->assertSee($this->variant->sku)
            ->assertSee('₹1,230.00')
            ->assertSee('CGST')
            ->assertDontSee('Update status')
            ->assertDontSee('Cancel order');

        $this->post("/admin/orders/{$order->uuid}/status", ['status' => 'processing'])->assertForbidden();
        $this->post("/admin/orders/{$order->uuid}/cancel", ['reason' => 'No'])->assertForbidden();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_an_order_manager_ships_an_order_with_tracking(): void
    {
        $order = $this->placeOrder('cod');
        $this->asStaff($this->withRole('order-manager'));

        $this->get("/admin/orders/{$order->uuid}")->assertOk()->assertSee('Update status')->assertSee('Tracking number');

        $this->post("/admin/orders/{$order->uuid}/status", [
            'status' => 'shipped',
            'carrier' => 'Delhivery',
            'tracking_number' => 'DL123',
            'tracking_url' => 'https://track.example.com/DL123',
        ])->assertRedirect("/admin/orders/{$order->uuid}")->assertSessionHas('success', "Order {$order->number} is now Shipped.");

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame('DL123', $order->shipment->tracking_number);
        $this->assertSame([8, 0], $this->stock());

        $this->get("/admin/orders/{$order->uuid}")->assertSee('Delhivery')->assertSee('DL123');
    }

    public function test_a_disallowed_move_shows_an_error_and_changes_nothing(): void
    {
        $order = $this->placeOrder('cod');
        $this->asStaff($this->withRole('order-manager'));

        $this->from("/admin/orders/{$order->uuid}")
            ->post("/admin/orders/{$order->uuid}/status", ['status' => 'delivered'])
            ->assertRedirect("/admin/orders/{$order->uuid}")
            ->assertSessionHas('error');

        $this->post("/admin/orders/{$order->uuid}/status", ['status' => 'shipped', 'tracking_url' => 'http://insecure.example.com'])
            ->assertSessionHasErrors('tracking_url');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_staff_cancel_an_order_and_stock_comes_back(): void
    {
        $order = $this->placeOrder('cod');
        $this->asStaff($this->withRole('order-manager'));

        $this->post("/admin/orders/{$order->uuid}/cancel", ['reason' => 'Out of stock'])
            ->assertRedirect("/admin/orders/{$order->uuid}")
            ->assertSessionHas('success', "Order {$order->number} cancelled.");

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame('Out of stock', $order->fresh()->cancellation_reason);
        $this->assertSame([10, 0], $this->stock());
    }

    public function test_a_refund_from_the_form_is_sent_once_even_if_submitted_twice(): void
    {
        $order = $this->placePaidOrder();
        $this->asStaff($this->withRole('order-manager'));

        $this->get("/admin/orders/{$order->uuid}")->assertOk()->assertSee('Up to ₹1,230.00 can be refunded.');

        $form = ['idempotency_key' => 'form-key-123456', 'amount' => '100.00', 'reason' => 'Damaged box'];
        $this->post("/admin/orders/{$order->uuid}/refunds", $form)->assertSessionHas('success', 'Refund processed.');
        $this->post("/admin/orders/{$order->uuid}/refunds", $form)->assertSessionHas('success', 'Refund processed.');

        $this->assertSame(1, Refund::query()->count());
        $this->assertSame('100.00', $order->fresh()->refunded_total);

        $this->post("/admin/orders/{$order->uuid}/refunds", ['idempotency_key' => 'form-key-other', 'amount' => '5000', 'reason' => 'Too much'])
            ->assertSessionHas('error', 'The refund must be more than ₹0.00 and at most ₹1,130.00.');
        $this->assertSame(1, Refund::query()->count());
    }

    public function test_support_cannot_refund_and_the_form_is_hidden(): void
    {
        $order = $this->placePaidOrder();
        $this->asStaff($this->withRole('support'));

        $this->get("/admin/orders/{$order->uuid}")->assertDontSee('can be refunded');
        $this->post("/admin/orders/{$order->uuid}/refunds", ['idempotency_key' => 'form-key-123456', 'amount' => '10', 'reason' => 'x'])
            ->assertForbidden();
    }

    public function test_a_delivered_cash_order_is_returned_without_restocking(): void
    {
        $order = $this->placeOrder('cod');
        $this->asStaff($this->withRole('order-manager'));
        $this->post("/admin/orders/{$order->uuid}/status", ['status' => 'shipped']);
        $this->post("/admin/orders/{$order->uuid}/status", ['status' => 'delivered']);

        $this->get("/admin/orders/{$order->uuid}")->assertSee('Mark returned')->assertSee('Cash orders are refunded outside the system.');

        $this->post("/admin/orders/{$order->uuid}/return", ['restock' => '0', 'refund' => '0', 'note' => 'Opened'])
            ->assertSessionHas('success', "Order {$order->number} marked returned.");

        $this->assertSame(OrderStatus::Returned, $order->fresh()->status);
        $this->assertSame([8, 0], $this->stock());
    }

    public function test_a_failed_refund_is_flagged_on_the_order_page(): void
    {
        $order = $this->placePaidOrder();
        Refund::query()->create([
            'payment_id' => Payment::query()->where('order_id', $order->id)->sole()->id,
            'order_id' => $order->id,
            'amount' => '50.00',
            'reason' => 'Late delivery',
            'status' => Refund::FAILED,
            'idempotency_key' => 'failed-refund-key',
            'error' => 'Gateway timeout',
        ]);

        $this->asStaff($this->withRole('support'))->get("/admin/orders/{$order->uuid}")
            ->assertOk()
            ->assertSee('A refund for this order failed at the payment gateway.')
            ->assertSee('Gateway timeout');
    }

    public function test_the_sidebar_shows_orders_only_with_permission(): void
    {
        $this->asStaff($this->withRole('support'))->get('/admin/dashboard')->assertSee(route('orders.index'));
        $this->asStaff($this->withRole('product-manager'))->get('/admin/dashboard')->assertDontSee(route('orders.index'));
    }
}
