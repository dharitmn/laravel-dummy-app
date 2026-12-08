<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The shopper's name and phone. PUT /api/v1/profile and the storefront profile form.
 */
class UpdateProfileRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
