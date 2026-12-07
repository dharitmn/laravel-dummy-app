<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\ProductVariant;

/**
 * Variants are part of their product: adding or editing one needs products.update.
 */
class StoreProductVariantRequest extends CatalogRequest
{
    protected array $booleans = ['is_active'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            // Each attribute has its own select; "none" arrives as an empty value.
            'attribute_value_ids' => array_values(array_filter((array) $this->input('attribute_value_ids', []), 'filled')),
        ]);
    }

    public function rules(): array
    {
        /** @var ProductVariant|null $variant */
        $variant = $this->route('variant');

        return [
            ...VariantRules::for('', $variant?->id),
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return VariantRules::messages();
    }
}
