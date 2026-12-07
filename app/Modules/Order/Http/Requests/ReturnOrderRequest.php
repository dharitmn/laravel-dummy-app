<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Whole-order return (K29). Refunding is the default and needs refunds.create.
 */
class ReturnOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        if (! $this->user()->can('update', $order)) {
            return false;
        }

        return ! $this->wantsRefund() || $this->user()->can('refund', $order);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:255'],
            'restock' => ['sometimes', 'boolean'],
            'refund' => ['sometimes', 'boolean'],
        ];
    }

    public function wantsRefund(): bool
    {
        return $this->boolean('refund', true);
    }

    public function wantsRestock(): bool
    {
        return $this->boolean('restock', true);
    }
}
