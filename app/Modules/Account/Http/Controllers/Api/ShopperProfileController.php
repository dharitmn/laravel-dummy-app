<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\ChangePasswordRequest;
use App\Modules\Account\Http\Requests\Api\UpdateProfileRequest;
use App\Modules\Account\Http\Resources\ShopperAccountResource;
use App\Modules\Account\Services\ShopperAuthService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopperProfileController extends Controller
{
    use ApiResponses;

    public function show(Request $request): JsonResponse
    {
        return $this->success(['account' => new ShopperAccountResource($request->user())]);
    }

    public function update(UpdateProfileRequest $request, ShopperAuthService $auth): JsonResponse
    {
        $shopper = $auth->updateProfile($request->user(), $request->validated());

        return $this->success(['account' => new ShopperAccountResource($shopper)], 'Profile updated.');
    }

    /**
     * Change the password and sign out every other device.
     */
    public function password(ChangePasswordRequest $request, ShopperAuthService $auth): JsonResponse
    {
        $shopper = $request->user();
        $auth->changePassword($shopper, $request->validated('password'), $shopper->currentAccessToken()?->getKey());

        return $this->success(null, 'Password changed. Other devices were signed out.');
    }
}
