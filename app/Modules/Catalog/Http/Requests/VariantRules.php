<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Validation for variant fields, used for the first variant of a new product
 * (prefix "variant.") and by the variant forms (no prefix).
 */
final class VariantRules
{
    public static function for(string $prefix = '', ?int $ignoreVariantId = null): array
    {
        return [
            "{$prefix}sku" => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9._\-\/]*$/',
                Rule::unique('product_variants', 'sku')->ignore($ignoreVariantId)],
            "{$prefix}price" => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            // MRP is the printed maximum retail price; the selling price may not exceed it.
            "{$prefix}mrp" => ['nullable', 'numeric', 'decimal:0,2', 'max:9999999999.99', "gte:{$prefix}price"],
            "{$prefix}weight_grams" => ['nullable', 'integer', 'min:0', 'max:1000000'],
            "{$prefix}attribute_value_ids" => ['sometimes', 'array'],
            "{$prefix}attribute_value_ids.*" => ['integer', 'distinct', Rule::exists('attribute_values', 'id')],
        ];
    }

    public static function messages(string $prefix = ''): array
    {
        return [
            "{$prefix}sku.regex" => 'Use letters, digits, dots, dashes, underscores or slashes.',
            "{$prefix}mrp.gte" => 'The MRP cannot be lower than the selling price.',
        ];
    }
}
