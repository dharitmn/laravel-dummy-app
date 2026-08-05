<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Models\User;
use App\Modules\User\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;

class ProfileService
{
    public function __construct(
        protected UserRepository $users,
        protected UserService $userService,
    ) {
    }

    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        $emailChanged = $data['email'] !== $user->email;

        /** @var User $user */
        $user = $this->users->update($user, [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        // A new address must be re-verified.
        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();
        }

        if ($avatar !== null) {
            $user = $this->userService->updateAvatar($user, $avatar);
        }

        return $user;
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();

        // Keep the current device logged in; revoke every other token.
        $currentTokenId = $user->currentAccessToken()?->id;
        $user->tokens()->when($currentTokenId, fn ($q) => $q->whereKeyNot($currentTokenId))->delete();

        activity('auth')->causedBy($user)->log('password_changed');
    }
}
