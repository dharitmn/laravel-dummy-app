<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Http\Requests\CancelOrderRequest;
use App\Modules\Order\Http\Requests\RefundOrderRequest;
use App\Modules\Order\Http\Requests\ReturnOrderRequest;
use App\Modules\Order\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\Order\Http\Resources\InvoiceResource;
use App\Modules\Order\Http\Resources\StaffOrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderLifecycleService;
use App\Modules\Order\Services\OrderSearch;
use App\Modules\Payment\Services\RefundService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Staff order operations under /api/v1/admin/orders (permissions orders.* and
 * refunds.create). The admin screens (Phase 5) call the same services.
 */
class StaffOrderController extends Controller
{
    use ApiResponses, AuthorizesRequests;

    private const DETAIL = ['items', 'addresses', 'histories.user', 'shopper', 'shipment', 'invoice', 'payments', 'refunds'];

    public function __construct(protected OrderLifecycleService $lifecycle, protected RefundService $refunds)
    {
    }

    public function index(Request $request, OrderSearch $search): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['nullable', Rule::in(['cod', 'online'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $orders = $search->query($filters)->with(['items', 'shopper'])->paginate($filters['per_page'] ?? 20);

        return $this->paginated(StaffOrderResource::collection($orders));
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)));
    }

    public function invoice(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        // Answered here: the API 404 handler would replace this message with "Resource not found."
        if ($order->invoice === null) {
            return $this->error(InvoiceResource::NOT_ISSUED, 404);
        }

        return $this->success(new InvoiceResource($order->invoice));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->lifecycle->advance($order, $request->status(), $request->user(), $request->validated('note'), $request->shipment());

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} is now {$order->status->label()}.");
    }

    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        $order = $this->lifecycle->cancel($order, $request->validated('reason'), $request->user());

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} cancelled.");
    }

    public function markReturned(ReturnOrderRequest $request, Order $order): JsonResponse
    {
        $order = $this->lifecycle->markReturned($order, $request->user(), $request->validated('note'), $request->wantsRestock(), $request->wantsRefund());

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} marked returned.");
    }

    /**
     * A partial or full refund of one online payment. The Idempotency-Key header makes a
     * retried request safe.
     */
    public function refund(RefundOrderRequest $request, Order $order): JsonResponse
    {
        $refund = $this->refunds->refundOrder(
            $order,
            $request->amountPaise(),
            $request->validated('reason'),
            $request->user(),
            $request->validated('idempotency_key'),
            $request->validated('payment_id'),
        );

        return $this->created(
            new StaffOrderResource($order->fresh()->load(self::DETAIL)),
            $refund->status === 'processed' ? 'Refund processed.' : 'Refund started.',
        );
    }
}
