<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreProductImageRequest;
use App\Modules\Catalog\Http\Requests\UpdateProductImageRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Services\ProductImageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class ProductImageController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ProductImageService $images)
    {
    }

    public function store(StoreProductImageRequest $request, Product $product): RedirectResponse
    {
        $this->images->store($product, $request->file('image'), $request->safe()->except('image'));

        return redirect()->route('catalog.products.edit', $product)->with('success', 'Image uploaded.');
    }

    public function update(UpdateProductImageRequest $request, Product $product, ProductImage $image): RedirectResponse
    {
        $this->images->update($image, $request->validated());

        return redirect()->route('catalog.products.edit', $product)->with('success', 'Image updated.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        $this->authorize('update', $product);

        $this->images->delete($image);

        return redirect()->route('catalog.products.edit', $product)->with('success', 'Image deleted.');
    }
}
