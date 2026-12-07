<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Variant rules:
 * - every product keeps at least one variant, and a published product keeps at least
 *   one active variant;
 * - a variant takes at most one value per attribute;
 * - all variants of a product use the same attributes (so the storefront can show one
 *   selector per attribute), and no two variants have the same combination of values.
 */
class ProductVariantService
{
    /**
     * @param  array<string, mixed>  $data  sku, price, mrp, weight_grams, is_active,
     *                                      attribute_value_ids
     */
    public function create(Product $product, array $data): ProductVariant
    {
        return DB::transaction(function () use ($product, $data) {
            $valueIds = $this->checkedValueIds($product, null, $data['attribute_value_ids'] ?? []);
            unset($data['attribute_value_ids']);

            $data['position'] ??= (int) $product->variants()->max('position') + 1;

            /** @var ProductVariant $variant */
            $variant = $product->variants()->create($data);
            $variant->attributeValues()->sync($valueIds);

            return $variant;
        });
    }

    public function update(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data) {
            $product = $variant->product;

            if (array_key_exists('attribute_value_ids', $data)) {
                $valueIds = $this->checkedValueIds($product, $variant, $data['attribute_value_ids'] ?? []);
                $variant->attributeValues()->sync($valueIds);
                unset($data['attribute_value_ids']);
            }

            if (($data['is_active'] ?? true) === false) {
                $this->ensureAnotherActiveVariant($product, $variant, 'deactivate');
            }

            $variant->update($data);

            return $variant;
        });
    }

    /**
     * Soft delete, so past orders keep their link to the variant.
     */
    public function delete(ProductVariant $variant): void
    {
        $product = $variant->product;

        if ($product->variants()->whereKeyNot($variant->id)->doesntExist()) {
            throw new CatalogRuleViolation('A product needs at least one variant. Add another variant before deleting this one.');
        }

        $this->ensureAnotherActiveVariant($product, $variant, 'delete');

        $variant->delete();
    }

    private function ensureAnotherActiveVariant(Product $product, ProductVariant $variant, string $action): void
    {
        if (! $product->isPublished() || ! $variant->is_active) {
            return;
        }

        $othersActive = $product->variants()->whereKeyNot($variant->id)->where('is_active', true)->exists();

        if (! $othersActive) {
            throw new CatalogRuleViolation("This is the last active variant of a published product. Unpublish the product before you {$action} it.");
        }
    }

    /**
     * @param  list<int|string>  $valueIds
     * @return list<int>
     */
    private function checkedValueIds(Product $product, ?ProductVariant $variant, array $valueIds): array
    {
        /** @var Collection<int, AttributeValue> $values */
        $values = AttributeValue::query()->with('attribute')->whereKey($valueIds)->get();

        $duplicate = $values->groupBy('attribute_id')->first(fn (Collection $group) => $group->count() > 1);

        if ($duplicate) {
            throw new CatalogRuleViolation("Choose only one {$duplicate->first()->attribute->name} per variant.");
        }

        $attributeIds = $values->pluck('attribute_id')->sort()->values()->all();
        $combination = $values->pluck('id')->sort()->values()->all();

        $siblings = $product->variants()
            ->with('attributeValues')
            ->when($variant, fn ($query) => $query->whereKeyNot($variant->id))
            ->get();

        foreach ($siblings as $sibling) {
            $siblingAttributes = $sibling->attributeValues->pluck('attribute_id')->sort()->values()->all();

            if ($siblingAttributes !== $attributeIds) {
                throw new CatalogRuleViolation('All variants of a product must use the same attributes as its other variants.');
            }

            if ($sibling->attributeValues->pluck('id')->sort()->values()->all() === $combination) {
                throw new CatalogRuleViolation("Another variant ({$sibling->sku}) already has this combination.");
            }
        }

        return $combination;
    }
}
