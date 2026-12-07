<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Partial or full refund of one online payment. API clients send the Idempotency-Key
 * header; the admin form sends a key generated when the page was rendered, so a double
 * submit refunds once.
 */
class RefundOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('refund', $this->route('order'));
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasHeader('Idempotency-Key')) {
            $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
            'amount' => ['required', 'decimal:0,2', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
            'payment_id' => ['nullable', 'uuid'],
        ];
    }

    public function amountPaise(): int
    {
        return (int) round((float) $this->validated('amount') * 100);
    }
}
