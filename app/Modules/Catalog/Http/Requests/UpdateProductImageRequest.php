<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

class UpdateProductImageRequest extends StoreProductImageRequest
{
    public function rules(): array
    {
        return [
            ...$this->detailRules(),
            'position' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
