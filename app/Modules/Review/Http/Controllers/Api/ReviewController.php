<?php

declare(strict_types=1);

namespace App\Modules\Review\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Review\Http\Requests\ReviewRequest;
use App\Modules\Review\Http\Resources\ReviewResource;
use App\Modules\Review\Services\ReviewService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Product reviews in the customer API (decision D11). Reading is public; writing needs a
 * shopper token and a delivered order containing the product.
 */
class ReviewController extends Controller
{
    use ApiResponses;

    public function __construct(protected ReviewService $reviews, protected StorefrontCatalogService $catalog)
    {
    }

    public function index(string $slug): JsonResponse
    {
        // The average and count are on the product itself ("rating").
        return $this->paginated(ReviewResource::collection($this->reviews->published($this->product($slug))));
    }

    /**
     * The shopper's own review (any status) and whether they may write one.
     */
    public function mine(Request $request, string $slug): JsonResponse
    {
        $product = $this->product($slug);
        $review = $this->reviews->mine($request->user(), $product);

        return $this->success([
            'eligibility' => $this->reviews->eligibility($request->user(), $product),
            'review' => $review ? ReviewResource::own($review) : null,
        ]);
    }

    public function store(ReviewRequest $request, string $slug): JsonResponse
    {
        $review = $this->reviews->submit($request->user(), $this->product($slug), $request->validated());

        return $this->created(ReviewResource::own($review), 'Thank you. Your review will appear once it is approved.');
    }

    private function product(string $slug): Product
    {
        return $this->catalog->products()->where('slug', $slug)->first()
            ?? throw new NotFoundHttpException('Product not found.');
    }
}
