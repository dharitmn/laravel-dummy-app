<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Http\Requests\CancelOrderRequest;
use App\Modules\Order\Http\Requests\RefundOrderRequest;
use App\Modules\Order\Http\Requests\ReturnOrderRequest;
use App\Modules\Order\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderLifecycleService;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Services\RefundService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Admin order screens. Every action calls the same services as the staff API
 * (OrderLifecycleService, RefundService) through the same form requests.
 */
class OrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected OrderLifecycleService $lifecycle, protected RefundService $refunds)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Order::class);

        return view('orders.index');
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['items', 'addresses', 'histories.user', 'shopper', 'shipment', 'invoice', 'payments.refunds', 'refunds.requester', 'refunds.payment']);

        // Cancel and Returned have their own forms because they move stock and money.
        $transitions = array_values(array_filter(
            $order->status->staffTransitions(),
            fn (OrderStatus $status) => ! in_array($status, [OrderStatus::Cancelled, OrderStatus::Returned], true),
        ));

        return view('orders.show', [
            'order' => $order,
            'transitions' => $transitions,
            'canCancel' => in_array(OrderStatus::Cancelled, $order->status->staffTransitions(), true),
            'canReturn' => in_array(OrderStatus::Returned, $order->status->staffTransitions(), true),
            'refundable' => $order->payments
                ->filter(fn (Payment $payment) => $payment->gateway !== 'cod' && in_array($payment->status, [Payment::CAPTURED, Payment::PARTIALLY_REFUNDED], true))
                ->values(),
            'hasOnlinePayment' => $order->payments->contains(fn (Payment $payment) => $payment->gateway !== 'cod'),
            // One key per rendered form: a double submit refunds once.
            'refundKey' => (string) Str::uuid(),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order = $this->lifecycle->advance($order, $request->status(), $request->user(), $request->validated('note'), $request->shipment());

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->number} is now {$order->status->label()}.");
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $order = $this->lifecycle->cancel($order, $request->validated('reason'), $request->user());

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->number} cancelled.");
    }

    public function markReturned(ReturnOrderRequest $request, Order $order): RedirectResponse
    {
        $order = $this->lifecycle->markReturned($order, $request->user(), $request->validated('note'), $request->wantsRestock(), $request->wantsRefund());

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->number} marked returned.");
    }

    public function refund(RefundOrderRequest $request, Order $order): RedirectResponse
    {
        $refund = $this->refunds->refundOrder(
            $order,
            $request->amountPaise(),
            $request->validated('reason'),
            $request->user(),
            $request->validated('idempotency_key'),
            $request->validated('payment_id'),
        );

        return redirect()->route('orders.show', $order)
            ->with('success', $refund->status === 'processed' ? 'Refund processed.' : 'Refund started. It completes when the payment gateway confirms it.');
    }
}
