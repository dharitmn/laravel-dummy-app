<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use App\Modules\User\Services\UserService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Native\Mobile\Attributes\OnNative;
use Native\Mobile\Events\Camera\PhotoTaken;
use Native\Mobile\Facades\Camera;

class ProfileForm extends Component
{
    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $statusMessage = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
    }

    public function save(): void
    {
        $user = auth()->user();

        $validated = Validator::make([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
        ])->validate();

        $user->fill($validated)->save();

        $this->statusMessage = 'Profile saved.';
    }

    /**
     * Open the native camera to take a new avatar photo.
     */
    public function takeAvatarPhoto(): void
    {
        rescue(fn () => Camera::getPhoto(), report: false);
    }

    #[OnNative(PhotoTaken::class)]
    public function handlePhotoTaken(string $path): void
    {
        if (! is_file($path)) {
            $this->statusMessage = 'Could not read the captured photo.';

            return;
        }

        app(UserService::class)->updateAvatar(
            auth()->user(),
            new UploadedFile($path, basename($path)),
        );

        $this->statusMessage = 'Avatar updated from camera.';
    }

    public function render()
    {
        return view('livewire.mobile.profile-form', [
            'user' => auth()->user(),
        ]);
    }
}
