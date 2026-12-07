<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\Inventory;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An empty threshold returns the variant to the store default.
 */
class UpdateStockThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('adjust', Inventory::class);
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('low_stock_threshold'))) {
            $this->merge(['low_stock_threshold' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
