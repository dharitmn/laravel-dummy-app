<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Requests\Storefront;

use App\Modules\Account\Http\Requests\Api\RegisterShopperRequest;

/**
 * Website sign-up: the same rules as the API, without a device name (the website uses a
 * session, not a token).
 */
class RegisterRequest extends RegisterShopperRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['device_name']);

        return $rules;
    }
}
