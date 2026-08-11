<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use App\Modules\Mobile\Support\ApiClient;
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
        $user = (array) session('mobile.user', []);

        $this->name = $user['name'] ?? '';
        $this->email = $user['email'] ?? '';
        $this->phone = $user['phone'] ?? null;
    }

    public function save(): void
    {
        $response = ApiClient::authed()->post('profile', [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
        ]);

        if ($response->status() === 422) {
            foreach ((array) $response->json('errors') as $field => $messages) {
                $this->addError($field, implode(' ', (array) $messages));
            }

            return;
        }

        if ($response->failed()) {
            $this->statusMessage = 'Server error ('.$response->status().'). Try again.';

            return;
        }

        session(['mobile.user' => array_merge(
            (array) session('mobile.user', []),
            (array) $response->json('data'),
        )]);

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

        $response = ApiClient::authed()
            ->attach('avatar', file_get_contents($path), basename($path))
            ->post('profile', [
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
            ]);

        if ($response->successful()) {
            session(['mobile.user' => array_merge(
                (array) session('mobile.user', []),
                (array) $response->json('data'),
            )]);
            $this->statusMessage = 'Avatar updated from camera.';
        } else {
            $this->statusMessage = 'Avatar upload failed ('.$response->status().').';
        }
    }

    public function render()
    {
        return view('livewire.mobile.profile-form', [
            'user' => (array) session('mobile.user', []),
        ]);
    }
}
