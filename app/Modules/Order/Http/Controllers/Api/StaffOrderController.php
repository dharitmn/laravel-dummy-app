<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Http\Resources\StaffOrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderLifecycleService;
use App\Modules\Payment\Exceptions\PaymentRuleViolation;
use App\Modules\Payment\Models\Payment;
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

    private const DETAIL = ['items', 'addresses', 'histories.user', 'shopper', 'shipment', 'payments', 'refunds'];

    public function __construct(protected OrderLifecycleService $lifecycle, protected RefundService $refunds)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['nullable', Rule::in(['cod', 'online'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $orders = Order::query()
            ->with(['items', 'shopper'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['payment_method'] ?? null, fn ($query, $method) => $method === 'cod'
                ? $query->where('payment_method', 'cod')
                : $query->where('payment_method', '!=', 'cod'))
            ->when($filters['search'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($query) => $query->where('number', 'like', $like)
                    ->orWhereHas('shopper', fn ($query) => $query->where('email', 'like', $like)->orWhere('name', 'like', $like)->orWhere('phone', 'like', $like)));
            })
            ->latest('placed_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 20);

        return $this->paginated(StaffOrderResource::collection($orders));
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)->except([OrderStatus::PendingPayment, OrderStatus::PaymentFailed])],
            'note' => ['nullable', 'string', 'max:255'],
            'carrier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:https', 'max:255'],
        ]);
        $to = OrderStatus::from($data['status']);

        $this->authorize($to === OrderStatus::Cancelled ? 'cancel' : 'update', $order);

        if ($to === OrderStatus::Returned && Payment::query()->where('order_id', $order->id)->where('gateway', '!=', 'cod')->exists()) {
            $this->authorize('refund', $order);
        }

        $order = $this->lifecycle->advance($order, $to, $request->user(), $data['note'] ?? null, $data);

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} is now {$order->status->label()}.");
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $order = $this->lifecycle->cancel($order, $data['reason'], $request->user());

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} cancelled.");
    }

    public function markReturned(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:255'],
            'restock' => ['sometimes', 'boolean'],
            'refund' => ['sometimes', 'boolean'],
        ]);
        $refund = (bool) ($data['refund'] ?? true);

        if ($refund) {
            $this->authorize('refund', $order);
        }

        $order = $this->lifecycle->markReturned($order, $request->user(), $data['note'] ?? null, (bool) ($data['restock'] ?? true), $refund);

        return $this->success(new StaffOrderResource($order->load(self::DETAIL)), "Order {$order->number} marked returned.");
    }

    /**
     * A partial or full refund of one online payment. The Idempotency-Key header makes a
     * retried request safe.
     */
    public function refund(Request $request, Order $order): JsonResponse
    {
        $this->authorize('refund', $order);
        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
            'amount' => ['required', 'decimal:0,2', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
            'payment_id' => ['nullable', 'uuid'],
        ]);

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', '!=', 'cod')
            ->whereIn('status', [Payment::CAPTURED, Payment::PARTIALLY_REFUNDED])
            ->when($data['payment_id'] ?? null, fn ($query, $uuid) => $query->where('uuid', $uuid))
            ->oldest('captured_at')
            ->first() ?? throw new PaymentRuleViolation('This order has no online payment that can be refunded.');

        $refund = $this->refunds->refund(
            $payment,
            (int) round((float) $data['amount'] * 100),
            $data['reason'],
            $request->user(),
            // Scoped to the order; hashed to fit refunds.idempotency_key (64 characters).
            'staff-'.substr(hash('sha256', $order->uuid.'|'.$data['idempotency_key']), 0, 58),
        );

        return $this->created(
            new StaffOrderResource($order->fresh()->load(self::DETAIL)),
            $refund->status === 'processed' ? 'Refund processed.' : 'Refund started.',
        );
    }
}
