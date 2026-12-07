<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

class UpdateProductRequest extends StoreProductRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return $this->productRules();
    }
}
