<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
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
        return $this->success(new OrderResource($this->own($request, $order)->load(['items', 'addresses', 'histories'])));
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
