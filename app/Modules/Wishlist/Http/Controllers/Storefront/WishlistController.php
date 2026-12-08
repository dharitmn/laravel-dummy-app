<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Wishlist\Http\Resources\WishlistItemResource;
use App\Modules\Wishlist\Services\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The signed-in shopper's wishlist on the storefront website. Same WishlistService and row
 * shape as the customer API.
 */
class WishlistController extends Controller
{
    public function __construct(protected WishlistService $wishlists)
    {
    }

    public function index(Request $request): View
    {
        return view('shop.wishlist.index', [
            'items' => $this->wishlists->items($request->user('customer'))
                ->map(fn (array $row) => WishlistItemResource::make($row, $request))
                ->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'variant_id' => ['nullable', 'uuid'],
        ]);

        $this->wishlists->add($request->user('customer'), $data['product_id'], $data['variant_id'] ?? null);

        return back()->with('success', 'Saved to your wishlist.');
    }

    public function destroy(Request $request, string $item): RedirectResponse
    {
        $this->wishlists->remove($request->user('customer'), $item);

        return redirect()->route('shop.wishlist')->with('success', 'Removed from your wishlist.');
    }
}
