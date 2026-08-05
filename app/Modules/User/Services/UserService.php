<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Models\User;
use App\Modules\User\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function __construct(protected UserRepository $users)
    {
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            /** @var User $user */
            $user = $this->users->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->syncRoles($data['roles'] ?? []);

            return $user;
        });
    }

    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $attributes = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? $user->is_active,
            ];

            // Only replace the password when a new one was provided.
            if (filled($data['password'] ?? null)) {
                $attributes['password'] = $data['password'];
            }

            $user = $this->users->update($user, $attributes);

            if (array_key_exists('roles', $data)) {
                $user->syncRoles($data['roles']);
            }

            return $user;
        });
    }

    public function delete(User $user): void
    {
        // Revoke API tokens so soft-deleted users lose mobile access immediately.
        $user->tokens()->delete();
        $this->users->delete($user);
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $file->store('avatars', 'public');

        return $this->users->update($user, ['avatar_path' => $path]);
    }
}
