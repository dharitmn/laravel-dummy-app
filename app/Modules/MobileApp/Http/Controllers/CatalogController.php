<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use App\Modules\MobileApp\Exceptions\ShopUnreachable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Home, categories, product listing with search and filters, and the product page. All
 * data comes from the public catalog endpoints of the shopper API.
 */
class CatalogController extends Controller
{
    /** Listing filters the API accepts (GET /products). */
    private const FILTERS = ['q', 'category', 'brand', 'min_price', 'max_price', 'in_stock', 'sort', 'page'];

    public function home(): View|RedirectResponse
    {
        if (! $this->tokens->onboarded()) {
            return redirect()->route('app.welcome');
        }

        $read = $this->read('home');

        return view('app.catalog.home', [
            'home' => $read['result']->array(),
            'offline' => $read['offline'],
        ]);
    }

    public function categories(): View
    {
        $read = $this->read('categories');

        return view('app.catalog.categories', [
            'categories' => $read['result']->array(),
            'offline' => $read['offline'],
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        return $this->listing($request, ['category' => $slug]);
    }

    public function products(Request $request): View
    {
        return $this->listing($request);
    }

    public function product(string $slug): View
    {
        $read = $this->read("products/{$slug}");
        $reviews = $this->read("products/{$slug}/reviews");
        $mine = null;

        if ($this->tokens->signedIn()) {
            try {
                $result = $this->api->get("products/{$slug}/reviews/mine");
                $mine = $result->ok() ? $result->array() : null;
            } catch (ShopUnreachable) {
                // Offline: the review form is simply not offered.
            }
        }

        return view('app.catalog.product', [
            'product' => $read['result']->array(),
            'reviews' => $reviews['result']->array(),
            'reviewsMeta' => $reviews['result']->meta,
            'mine' => $mine,
            'offline' => $read['offline'],
        ]);
    }

    /**
     * @param  array<string, string>  $fixed
     */
    private function listing(Request $request, array $fixed = []): View
    {
        $filters = array_filter(
            array_merge($request->only(self::FILTERS), $fixed),
            fn ($value) => $value !== null && $value !== '',
        );
        $filters['per_page'] = 20;

        $read = $this->read('products', $filters);
        $result = $read['result'];

        $categories = [];
        try {
            $categories = $this->read('categories')['result']->array();
        } catch (ShopUnreachable) {
            // The filter list is optional.
        }

        return view('app.catalog.products', [
            'products' => $result->ok() ? $result->array() : [],
            'meta' => $result->meta,
            'filters' => $filters,
            'category' => $fixed['category'] ?? null,
            'categories' => $categories,
            'problem' => $result->ok() ? null : $result->errorMessage(),
            'invalid' => $result->errors,
            'offline' => $read['offline'],
        ]);
    }
}
