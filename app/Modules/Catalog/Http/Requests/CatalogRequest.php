<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared input clean-up for catalog forms: trims text and turns checkbox values
 * ("0"/"1"/"on") into real booleans when the field was sent. Admin forms send a hidden
 * "0" before each checkbox, so an unticked box arrives as false.
 */
abstract class CatalogRequest extends FormRequest
{
    /** @var list<string> */
    protected array $booleans = [];

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach ($this->booleans as $field) {
            if ($this->has($field)) {
                $merge[$field] = $this->boolean($field);
            }
        }

        foreach (['slug', 'parent_id', 'brand_id', 'position', 'variant_id'] as $optional) {
            if ($this->has($optional) && blank($this->input($optional))) {
                $merge[$optional] = null;
            }
        }

        $this->merge($merge);
    }

    /** Money: positive, at most two decimals, within decimal(12,2). */
    protected function priceRules(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'];
    }
}
