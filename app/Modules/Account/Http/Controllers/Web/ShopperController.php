<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;

/**
 * Read-only shopper screens for staff (shoppers.view).
 */
class ShopperController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', ShopperAccount::class);

        return view('shoppers.index');
    }

    public function show(ShopperAccount $shopper): View
    {
        $this->authorize('view', $shopper);

        $shopper->load(['addresses' => fn ($query) => $query->orderByDesc('is_default_shipping')->orderBy('id')]);

        $orders = Order::query()->where('shopper_account_id', $shopper->id);

        return view('shoppers.show', [
            'shopper' => $shopper,
            'orderCount' => (clone $orders)->count(),
            'recentOrders' => (clone $orders)->latest('placed_at')->latest('id')->limit(10)->get(),
        ]);
    }
}
