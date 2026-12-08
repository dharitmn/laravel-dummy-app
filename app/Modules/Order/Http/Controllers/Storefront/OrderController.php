<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Order\Exceptions\OrderRuleViolation;
use App\Modules\Order\Http\Controllers\Api\ShopperOrderController;
use App\Modules\Order\Http\Resources\InvoiceResource;
use App\Modules\Order\Http\Resources\OrderResource;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shopper's order history on the storefront (guard "customer"). Own orders only:
 * another shopper's order is 404. Same OrderResource and OrderLifecycleService as the API.
 */
class OrderController extends Controller
{
    public const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('shopper_account_id', $request->user()->id)
            ->withCount('items')
            ->latest('placed_at')->latest('id')
            ->paginate(self::PER_PAGE);

        return view('shop.account.orders.index', ['orders' => $orders]);
    }

    public function show(Request $request, string $order): View
    {
        $model = ShopperOrderController::findOwn($request, $order)->load(['items', 'addresses', 'histories', 'invoice']);

        return view('shop.account.orders.show', [
            'order' => (new OrderResource($model))->resolve($request),
            'awaitingPayment' => ! $model->isCashOnDelivery() && $model->status->value === 'pending_payment',
        ]);
    }

    public function cancel(Request $request, string $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $cancelled = $lifecycle->cancel(ShopperOrderController::findOwn($request, $order), $data['reason'] ?? 'Cancelled by the customer.');

        return redirect()->route('shop.account.orders.show', $cancelled->uuid)
            ->with('success', OrderLifecycleService::cancelledMessage($cancelled));
    }

    /**
     * Opens the printable GST invoice through a short-lived signed link.
     */
    public function invoice(Request $request, string $order): RedirectResponse
    {
        $invoice = ShopperOrderController::findOwn($request, $order)->invoice
            ?? throw new OrderRuleViolation(InvoiceResource::NOT_ISSUED);

        return redirect()->away(InvoiceResource::downloadUrl($invoice));
    }
}
