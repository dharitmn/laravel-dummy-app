<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Product;
use Illuminate\Validation\Rule;

/**
 * A new product with its first variant. Prices come only from this validated input
 * and are stored on the variant; nothing about price is trusted from elsewhere.
 */
class StoreProductRequest extends CatalogRequest
{
    protected array $booleans = ['is_featured'];

    public function authorize(): bool
    {
        return $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->has('variant.sku')) {
            $this->merge(['variant' => [
                ...$this->input('variant', []),
                'sku' => strtoupper(trim((string) $this->input('variant.sku'))),
            ]]);
        }
    }

    public function rules(): array
    {
        return [
            ...$this->productRules(),
            'variant' => ['required', 'array'],
            ...VariantRules::for('variant.'),
        ];
    }

    /** Product-level fields, shared with UpdateProductRequest. */
    protected function productRules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'alpha_dash', 'max:220', Rule::unique('products', 'slug')->ignore($product)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            // New assignments must use an active HSN code; a product may keep the code it
            // already has even if that code was deactivated later.
            'hsn_code_id' => ['required', 'integer', Rule::exists('hsn_codes', 'id')->where(
                fn ($query) => $query->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $product?->hsn_code_id ?? 0))
            )],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'hsn_code_id.exists' => 'Choose an active HSN code.',
            ...VariantRules::messages('variant.'),
        ];
    }
}
