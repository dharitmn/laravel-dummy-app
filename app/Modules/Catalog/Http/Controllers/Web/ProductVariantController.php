<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreProductVariantRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductVariantRequest;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\ProductVariantService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ProductVariantService $variants)
    {
    }

    public function store(StoreProductVariantRequest $request, Product $product): RedirectResponse
    {
        $variant = $this->variants->create($product, $request->validated());

        return redirect()->route('catalog.products.edit', $product)->with('success', "Variant {$variant->sku} added.");
    }

    public function edit(Product $product, ProductVariant $variant): View
    {
        $this->authorize('update', $product);

        return view('catalog.products.variant-edit', [
            'product' => $product,
            'variant' => $variant->load('attributeValues'),
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProductVariantRequest $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->variants->update($variant, $request->validated());

        return redirect()->route('catalog.products.edit', $product)->with('success', "Variant {$variant->sku} updated.");
    }

    public function destroy(Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->authorize('update', $product);

        $this->variants->delete($variant);

        return redirect()->route('catalog.products.edit', $product)->with('success', "Variant {$variant->sku} deleted.");
    }
}
