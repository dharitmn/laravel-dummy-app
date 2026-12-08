<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A shopper's password change. PUT /api/v1/profile/password (token, guard "sanctum") and
 * the storefront account form (session, guard "customer").
 */
class ChangePasswordRequest extends FormRequest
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
        $guard = $this->is('api/*') ? 'sanctum' : 'customer';

        return [
            'current_password' => ['required', 'string', 'current_password:'.$guard],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
