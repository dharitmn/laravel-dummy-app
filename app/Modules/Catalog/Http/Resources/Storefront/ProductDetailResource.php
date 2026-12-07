<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Storefront;

use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Http\Request;

/**
 * The product page: card fields plus description, every image, the attribute options and
 * each active variant with its stock. "max_quantity" is what one cart line may hold now.
 *
 * @mixin Product
 */
class ProductDetailResource extends ProductSummaryResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cap = (int) config('shop.max_quantity_per_line');
        $variantUuids = $this->variants->pluck('uuid', 'id');

        $values = $this->variants->flatMap(fn (ProductVariant $v) => $v->attributeValues);
        $options = $values->unique('id')
            ->sortBy(fn (AttributeValue $value) => [$value->attribute->position, $value->attribute->name, $value->position ?? 0, $value->value])
            ->groupBy(fn (AttributeValue $value) => $value->attribute->name)
            ->map(fn ($group, $name) => ['attribute' => $name, 'values' => $group->pluck('value')->values()->all()])
            ->values()
            ->all();

        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'tax' => [
                'hsn_code' => $this->hsnCode->code,
                'gst_rate' => self::money($this->hsnCode->gst_rate),
                'prices_include_gst' => (bool) $this->prices_include_gst,
            ],
            'images' => $this->images->map(fn (ProductImage $image) => [
                'url' => $image->url(),
                'alt' => $image->alt ?: $this->name,
                'variant_id' => $image->variant_id ? $variantUuids->get($image->variant_id) : null,
            ])->values()->all(),
            'options' => $options,
            'variants' => $this->variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->uuid,
                'sku' => $variant->sku,
                'label' => $variant->label(),
                'price' => self::money($variant->price),
                'mrp' => self::money($variant->mrp),
                'attributes' => $variant->attributeValues
                    ->sortBy(fn (AttributeValue $value) => [$value->attribute->position, $value->attribute->name])
                    ->map(fn (AttributeValue $value) => ['attribute' => $value->attribute->name, 'value' => $value->value])
                    ->values()->all(),
                'in_stock' => ($variant->available ?? 0) > 0,
                'max_quantity' => min($cap, (int) ($variant->available ?? 0)),
            ])->values()->all(),
        ];
    }
}
