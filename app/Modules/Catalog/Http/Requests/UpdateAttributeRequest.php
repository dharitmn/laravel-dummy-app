<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests;

class UpdateAttributeRequest extends StoreAttributeRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('attribute'));
    }
}
