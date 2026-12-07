<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Models\Inventory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * mode "add" or "remove" changes stock by the quantity with a reason; mode "count"
 * records a physical count (the quantity becomes the stock on hand).
 */
class StoreStockAdjustmentRequest extends FormRequest
{
    public const MODES = ['add', 'remove', 'count'];

    public function authorize(): bool
    {
        return $this->user()->can('adjust', Inventory::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $this->merge(['note' => trim($this->input('note')) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $counting = $this->input('mode') === 'count';

        return [
            'mode' => ['required', Rule::in(self::MODES)],
            'quantity' => ['required', 'integer', $counting ? 'min:0' : 'min:1', 'max:1000000'],
            'reason' => [$counting ? 'nullable' : 'required', Rule::enum(AdjustmentReason::class)],
            'note' => ['nullable', 'string', 'max:500', 'required_if:reason,'.AdjustmentReason::Other->value],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required_if' => 'Explain the adjustment in the note when the reason is "Other".',
        ];
    }
}
