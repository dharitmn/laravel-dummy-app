<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Api\ProductFilterRequest;
use App\Modules\Catalog\Http\Resources\Storefront\BrandResource;
use App\Modules\Catalog\Http\Resources\Storefront\ProductDetailResource;
use App\Modules\Catalog\Http\Resources\Storefront\ProductSummaryResource;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Marketing\Http\Resources\BannerResource;
use App\Modules\Marketing\Services\BannerService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Public catalog for the storefront and the customer app. No account needed.
 */
class StorefrontCatalogController extends Controller
{
    use ApiResponses;

    public const HOME_LIMIT = 12;

    public function __construct(protected StorefrontCatalogService $catalog)
    {
    }

    public function home(BannerService $banners): JsonResponse
    {
        return $this->success([
            'banners' => BannerResource::collection($banners->live())->resolve(),
            'categories' => collect($this->catalog->categoryTree())
                ->map(fn (array $category) => [...$category, 'children' => []])
                ->all(),
            'featured' => ProductSummaryResource::collection($this->catalog->latest(self::HOME_LIMIT, true))->resolve(),
            'new_arrivals' => ProductSummaryResource::collection($this->catalog->latest(self::HOME_LIMIT))->resolve(),
        ]);
    }

    public function categories(): JsonResponse
    {
        return $this->success($this->catalog->categoryTree());
    }

    public function brands(): JsonResponse
    {
        return $this->success(BrandResource::collection($this->catalog->brands())->resolve());
    }

    public function products(ProductFilterRequest $request): JsonResponse
    {
        return $this->paginated(ProductSummaryResource::collection($this->catalog->paginate($request->filters())));
    }

    public function search(ProductFilterRequest $request): JsonResponse
    {
        return $this->products($request);
    }

    public function show(string $slug): JsonResponse
    {
        $product = $this->catalog->findBySlug($slug) ?? throw new NotFoundHttpException('Product not found.');

        return $this->success(new ProductDetailResource($product));
    }
}
