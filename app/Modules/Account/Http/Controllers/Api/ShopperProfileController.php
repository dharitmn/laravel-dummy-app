<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Resources\ShopperAccountResource;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ShopperProfileController extends Controller
{
    use ApiResponses;

    public function show(Request $request): JsonResponse
    {
        return $this->success(['account' => new ShopperAccountResource($request->user())]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $request->user()->update($data);

        return $this->success(['account' => new ShopperAccountResource($request->user())], 'Profile updated.');
    }

    /**
     * Change the password and sign out every other device.
     */
    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $shopper = $request->user();
        $shopper->update(['password' => $data['password']]);
        $shopper->tokens()->whereKeyNot($shopper->currentAccessToken()?->getKey())->delete();

        activity('shopper-auth')->causedBy($shopper)->log('password_changed');

        return $this->success(null, 'Password changed. Other devices were signed out.');
    }
}
