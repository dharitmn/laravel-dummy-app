<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

class UpdateBrandRequest extends StoreBrandRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('brand'));
    }
}
