<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Product;
use Illuminate\Validation\Rule;

class StoreProductImageRequest extends CatalogRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:'.implode(',', config('catalog.image_mimes')), 'max:'.config('catalog.image_max_kb')],
            ...$this->detailRules(),
        ];
    }

    protected function detailRules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');

        return [
            'alt' => ['nullable', 'string', 'max:160'],
            // An image may be tied to one variant of the same product (for example a colour).
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')
                ->where('product_id', $product->id)->whereNull('deleted_at')],
        ];
    }
}
