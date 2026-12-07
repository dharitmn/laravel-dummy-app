<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Attributes (size, colour) and their values. A value used by any variant, including
 * deleted variants kept for order history, cannot be deleted.
 */
class AttributeService
{
    public function create(array $data): Attribute
    {
        $data['slug'] = Slug::unique(Attribute::class, $data['slug'] ?? $data['name']);

        return Attribute::query()->create($data);
    }

    public function update(Attribute $attribute, array $data): Attribute
    {
        $data['slug'] = Slug::unique(Attribute::class, $data['slug'] ?? $data['name'], $attribute->id);

        $attribute->update($data);

        return $attribute;
    }

    public function delete(Attribute $attribute): void
    {
        if ($this->valuesInUse($attribute->values()->pluck('id')->all())) {
            throw new CatalogRuleViolation("{$attribute->name} is used by product variants and cannot be deleted.");
        }

        $attribute->delete();
    }

    public function addValue(Attribute $attribute, array $data): AttributeValue
    {
        $data['slug'] = $this->valueSlug($attribute, $data['value']);
        $data['position'] ??= (int) $attribute->values()->max('position') + 1;

        return $attribute->values()->create($data);
    }

    public function updateValue(AttributeValue $value, array $data): AttributeValue
    {
        $data['slug'] = $this->valueSlug($value->attribute, $data['value'], $value->id);

        if (($data['position'] ?? null) === null) {
            unset($data['position']);
        }

        $value->update($data);

        return $value;
    }

    public function deleteValue(AttributeValue $value): void
    {
        if ($this->valuesInUse([$value->id])) {
            throw new CatalogRuleViolation("{$value->value} is used by product variants and cannot be deleted.");
        }

        $value->delete();
    }

    private function valueSlug(Attribute $attribute, string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value) ?: 'value';

        $taken = $attribute->values()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($taken) {
            throw new CatalogRuleViolation("{$attribute->name} already has the value {$value}.");
        }

        return $slug;
    }

    /**
     * @param  list<int>  $valueIds
     */
    private function valuesInUse(array $valueIds): bool
    {
        return $valueIds !== []
            && DB::table('variant_attribute_values')->whereIn('attribute_value_id', $valueIds)->exists();
    }
}
