<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Order\Http\Resources\InvoiceResource;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderLifecycleService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The shopper's own orders. Another shopper's order answers 404.
 */
class ShopperOrderController extends Controller
{
    use ApiResponses;

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('shopper_account_id', $request->user()->id)
            ->with('items')
            ->latest('placed_at')
            ->latest('id')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))));

        return $this->paginated(OrderResource::collection($orders));
    }

    public function show(Request $request, string $order): JsonResponse
    {
        return $this->success(new OrderResource($this->own($request, $order)->load(['items', 'addresses', 'histories', 'invoice'])));
    }

    /**
     * The GST invoice, once the order has shipped. download_url opens a printable copy.
     */
    public function invoice(Request $request, string $order): JsonResponse
    {
        $invoice = $this->own($request, $order)->invoice;

        // Answered here: the API 404 handler would replace this message with "Resource not found."
        if ($invoice === null) {
            return $this->error(InvoiceResource::NOT_ISSUED, 404);
        }

        return $this->success(new InvoiceResource($invoice));
    }

    /**
     * The shopper cancels their own order (allowed until it is packed). Stock goes back
     * and an online payment is refunded in full.
     */
    public function cancel(Request $request, string $order, OrderLifecycleService $lifecycle): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $cancelled = $lifecycle->cancel($this->own($request, $order), $data['reason'] ?? 'Cancelled by the customer.');

        return $this->success(
            new OrderResource($cancelled->load(['items', 'addresses', 'histories', 'invoice'])),
            (float) $cancelled->refunded_total > 0 ? 'Order cancelled. Your refund has been started.' : 'Order cancelled.',
        );
    }

    public static function findOwn(Request $request, string $uuid): Order
    {
        return Order::query()
            ->where('shopper_account_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->first() ?? throw new NotFoundHttpException('Order not found.');
    }

    private function own(Request $request, string $uuid): Order
    {
        return self::findOwn($request, $uuid);
    }
}
