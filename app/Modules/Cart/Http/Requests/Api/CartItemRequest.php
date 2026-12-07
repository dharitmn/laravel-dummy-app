<?php

declare(strict_types=1);

namespace App\Modules\Cart\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /cart/items needs variant_id and quantity; PUT /cart/items/{variant} only quantity
 * (zero removes the line). Limits on quantity are business rules in CartService.
 */
class CartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $adding = $this->isMethod('post');

        return [
            'variant_id' => $adding ? ['required', 'uuid'] : ['prohibited'],
            'quantity' => ['required', 'integer', $adding ? 'min:1' : 'min:0', 'max:1000'],
        ];
    }
}
