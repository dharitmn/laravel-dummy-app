<?php

declare(strict_types=1);

namespace App\Modules\Wishlist\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Resources\Storefront\ProductSummaryResource;
use App\Modules\Shared\Concerns\ApiResponses;
use App\Modules\Wishlist\Services\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use ApiResponses;

    public function __construct(protected WishlistService $wishlists)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = $this->wishlists->items($request->user())->map(fn (array $row) => [
            'id' => $row['item']->uuid,
            'available' => $row['product'] !== null && ($row['item']->variant_id === null || $row['variant'] !== null),
            'product' => $row['product']
                ? (new ProductSummaryResource($row['product']))->resolve($request)
                : ['id' => $row['item']->product?->uuid, 'name' => $row['item']->product?->name],
            'variant' => $row['item']->variant ? [
                'id' => $row['item']->variant->uuid,
                'label' => $row['variant']?->label(),
                'price' => $row['variant'] ? ProductSummaryResource::money($row['variant']->price) : null,
                'in_stock' => ($row['variant']?->available ?? 0) > 0,
            ] : null,
            'added_at' => $row['item']->created_at?->toIso8601String(),
        ])->values()->all();

        return $this->success($data);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'variant_id' => ['nullable', 'uuid'],
        ]);

        $item = $this->wishlists->add($request->user(), $data['product_id'], $data['variant_id'] ?? null);

        return $this->created(['id' => $item->uuid], 'Saved to your wishlist.');
    }

    public function destroy(Request $request, string $item): JsonResponse
    {
        $this->wishlists->remove($request->user(), $item);

        return $this->noContent('Removed from your wishlist.');
    }
}
