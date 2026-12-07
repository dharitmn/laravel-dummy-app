<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Models\Attribute;
use Illuminate\Validation\Rule;

class StoreAttributeRequest extends CatalogRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Attribute::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'alpha_dash', 'max:80', Rule::unique('attributes', 'slug')->ignore($this->route('attribute'))],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if ($key === null) {
            $data['position'] ??= 0;
        }

        return $data;
    }
}
