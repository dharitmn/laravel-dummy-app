<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\Api\ProductFilterRequest;
use App\Modules\Catalog\Http\Resources\Storefront\ProductDetailResource;
use App\Modules\Catalog\Http\Resources\Storefront\ProductSummaryResource;
use App\Modules\Catalog\Services\StorefrontCatalogService;
use App\Modules\Marketing\Services\BannerService;
use App\Modules\Review\Http\Resources\ReviewResource;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Storefront website catalog pages (decision D10). Reads the same StorefrontCatalogService
 * and resources as the customer API, so the website and the app show the same products,
 * prices and stock.
 */
class CatalogController extends Controller
{
    public const HOME_LIMIT = 8;

    public function __construct(protected StorefrontCatalogService $catalog)
    {
    }

    public function home(Request $request, BannerService $banners): View|RedirectResponse
    {
        // Inside the NativePHP shell the root still opens the mobile app until Phase 7.
        if (! empty($_SERVER['NATIVEPHP_PLATFORM']) || ! empty(getenv('NATIVEPHP_PLATFORM'))) {
            return redirect()->route('mobile.dashboard');
        }

        return view('shop.catalog.home', [
            'banners' => $banners->live(),
            'categories' => $this->catalog->categoryTree(),
            'featured' => ProductSummaryResource::collection($this->catalog->latest(self::HOME_LIMIT, true))->resolve($request),
            'newArrivals' => ProductSummaryResource::collection($this->catalog->latest(self::HOME_LIMIT))->resolve($request),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $page = $this->catalog->paginate($filters);

        return view('shop.catalog.index', [
            'products' => ProductSummaryResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'filters' => $filters,
            'brands' => $this->catalog->brands(),
            'category' => null,
            'subcategories' => [],
            'canonical' => $this->canonical($page, route('shop.products.index')),
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        $category = $this->catalog->findCategory($slug) ?? throw new NotFoundHttpException;

        $filters = ['category' => $category->slug] + $this->filters($request);
        $page = $this->catalog->paginate($filters);

        return view('shop.catalog.index', [
            'products' => ProductSummaryResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'filters' => $filters,
            'brands' => $this->catalog->brands(),
            'category' => $category,
            'subcategories' => $this->catalog->childrenOf($category->slug),
            'canonical' => $this->canonical($page, route('shop.categories.show', $category->slug)),
        ]);
    }

    public function show(Request $request, string $slug, ReviewService $reviews): View
    {
        $product = $this->catalog->findBySlug($slug) ?? throw new NotFoundHttpException;
        $shopper = $request->user('customer');
        $published = $reviews->published($product, ReviewService::PER_PAGE, 'reviews_page')->fragment('reviews');
        $own = $shopper ? $reviews->mine($shopper, $product) : null;

        return view('shop.catalog.show', [
            'product' => (new ProductDetailResource($product))->resolve($request),
            'rating' => $reviews->summary($product),
            'reviews' => $published,
            'reviewItems' => ReviewResource::collection($published->getCollection())->resolve($request),
            'ownReview' => $own ? ReviewResource::own($own)->resolve($request) : null,
            'reviewEligibility' => $shopper ? $reviews->eligibility($shopper, $product) : null,
        ]);
    }

    /**
     * The valid filters in the query string. Invalid values are ignored, not reported: a
     * listing link with a bad parameter still shows products.
     *
     * @return array<string, mixed>
     */
    protected function filters(Request $request): array
    {
        $filters = Validator::make($request->query(), ProductFilterRequest::filterRules())->valid();
        $filters['in_stock'] = $request->boolean('in_stock');
        $filters['featured'] = $request->boolean('featured');
        unset($filters['page']);

        return $filters;
    }

    /**
     * Canonical URL of a listing: the plain page URL, plus the page number after page 1.
     */
    protected function canonical(LengthAwarePaginator $page, string $base): string
    {
        return $page->currentPage() > 1 ? $base.'?page='.$page->currentPage() : $base;
    }
}
