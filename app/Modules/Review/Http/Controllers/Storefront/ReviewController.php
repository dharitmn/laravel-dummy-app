<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Review\Http\Requests\ReviewRequest;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Review form on the storefront product page (decision D11). Signed-in shoppers with a
 * delivered order containing the product; ReviewService checks.
 */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, string $slug, ReviewService $reviews, StorefrontCatalogService $catalog): RedirectResponse
    {
        $product = $catalog->products()->where('slug', $slug)->first() ?? throw new NotFoundHttpException;

        $reviews->submit($request->user(), $product, $request->validated());

        return redirect()->to(route('shop.products.show', $product->slug).'#reviews')
            ->with('success', 'Thank you. Your review will appear once it is approved.');
    }
}
