<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Shared\Concerns\ApiResponses;
use App\Modules\User\Http\Requests\UpdatePasswordRequest;
use App\Modules\User\Http\Requests\UpdateProfileRequest;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Services\ProfileService;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    use ApiResponses;

    public function __construct(protected ProfileService $profileService)
    {
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profileService->updateProfile(
            $request->user(),
            $request->validated(),
            $request->file('avatar'),
        );

        return $this->success(new UserResource($user->load('roles')), 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->profileService->updatePassword($request->user(), $request->validated()['password']);

        return $this->success(null, 'Password changed.');
    }

    /**
     * Store the device push token reported by the mobile app.
     */
    public function updateFcmToken(\Illuminate\Http\Request $request): JsonResponse
    {
        $request->validate(['token' => ['required', 'string', 'max:512']]);

        $request->user()->forceFill(['fcm_token' => $request->string('token')])->saveQuietly();

        return $this->success(null, 'Push token stored.');
    }
}
