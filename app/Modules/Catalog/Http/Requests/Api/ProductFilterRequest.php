<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Api;

use App\Modules\Catalog\Services\StorefrontCatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query string of GET /products and GET /products/search. Public, no account needed.
 */
class ProductFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $search = $this->routeIs('api.shop.products.search');

        return [
            'q' => [$search ? 'required' : 'nullable', 'string', 'min:2', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:500'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'in_stock' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(StorefrontCatalogService::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.StorefrontCatalogService::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $data = $this->validated();
        $data['in_stock'] = $this->boolean('in_stock');
        $data['featured'] = $this->boolean('featured');

        return $data;
    }
}
