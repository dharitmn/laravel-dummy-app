<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Product images live on the catalog image disk under catalog/products/{product uuid}.
 * The image with the lowest position is the main image.
 */
class ProductImageService
{
    public function store(Product $product, UploadedFile $file, array $data = []): ProductImage
    {
        $path = $file->store("catalog/products/{$product->uuid}", config('catalog.image_disk'));

        return $product->images()->create([
            'path' => $path,
            'alt' => $data['alt'] ?? null,
            'variant_id' => $data['variant_id'] ?? null,
            'position' => (int) $product->images()->max('position') + 1,
        ]);
    }

    public function update(ProductImage $image, array $data): ProductImage
    {
        $image->update($data);

        return $image;
    }

    public function delete(ProductImage $image): void
    {
        Storage::disk(config('catalog.image_disk'))->delete($image->path);
        $image->delete();
    }
}
