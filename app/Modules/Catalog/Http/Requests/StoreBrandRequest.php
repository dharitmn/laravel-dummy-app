<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Brand;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends CatalogRequest
{
    protected array $booleans = ['is_active', 'remove_logo'];

    public function authorize(): bool
    {
        return $this->user()->can('create', Brand::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'alpha_dash', 'max:140', Rule::unique('brands', 'slug')->ignore($this->route('brand'))],
            'logo' => ['nullable', 'image', 'mimes:'.implode(',', config('catalog.image_mimes')), 'max:'.config('catalog.image_max_kb')],
            'remove_logo' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** Brand fields only; the logo file is handled separately by the service. */
    public function brandData(): array
    {
        return collect($this->validated())->except(['logo', 'remove_logo'])->all();
    }
}
