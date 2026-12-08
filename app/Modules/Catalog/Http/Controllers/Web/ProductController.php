<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductRequest;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CategoryService;
use App\Modules\Catalog\Services\ProductService;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected ProductService $products,
        protected CategoryService $categories,
        protected StockService $stock,
    ) {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Product::class);

        return view('catalog.products.index');
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('catalog.products.create', [
            ...$this->formOptions(),
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated());

        return redirect()->route('catalog.products.edit', $product)
            ->with('success', "{$product->name} created as a draft. Add images and variants, then publish it.");
    }

    /**
     * The product workspace: details, variants, images and the publish controls.
     */
    public function edit(Product $product): View
    {
        $this->authorize('view', $product);

        $product->load(['variants.attributeValues.attribute', 'images.variant', 'category', 'hsnCode']);

        return view('catalog.products.edit', [
            ...$this->formOptions($product),
            'product' => $product,
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
            'publishProblems' => $this->products->publishProblems($product),
            // Null hides the stock column for users without inventory.view.
            'stockByVariant' => auth()->user()->can('viewAny', Inventory::class)
                ? $this->stock->levelsFor($product->variants)
                : null,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated());

        return redirect()->route('catalog.products.edit', $product)->with('success', 'Product details saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $this->products->delete($product);

        return redirect()->route('catalog.products.index')->with('success', "{$product->name} deleted.");
    }

    public function publish(Product $product): RedirectResponse
    {
        $this->authorize('publish', $product);

        $this->products->publish($product);

        return back()->with('success', "{$product->name} is published.");
    }

    public function unpublish(Product $product): RedirectResponse
    {
        $this->authorize('publish', $product);

        $this->products->unpublish($product);

        return back()->with('success', "{$product->name} is back to draft and hidden from customers.");
    }

    public function archive(Product $product): RedirectResponse
    {
        $this->authorize('publish', $product);

        $this->products->archive($product);

        return back()->with('success', "{$product->name} is archived and hidden from customers.");
    }

    private function formOptions(?Product $product = null): array
    {
        return [
            'categories' => $this->categories->tree(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'hsnCodes' => HsnCode::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $product?->hsn_code_id ?? 0))
                ->orderBy('code')
                ->get(),
        ];
    }
}
