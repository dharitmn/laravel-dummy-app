<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

/**
 * Adding, renaming or reordering a value is an update of its attribute.
 */
class AttributeValueRequest extends CatalogRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('attribute'));
    }

    public function rules(): array
    {
        return [
            'value' => ['required', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
