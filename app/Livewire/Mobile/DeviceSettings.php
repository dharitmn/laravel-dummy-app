<?php

declare(strict_types=1);

namespace App\Livewire\Mobile;

use Livewire\Component;
use Native\Mobile\Attributes\OnNative;
use Native\Mobile\Events\Biometric\Completed as BiometricCompleted;
use Native\Mobile\Events\Geolocation\LocationReceived;
use Native\Mobile\Events\PushNotification\TokenGenerated;
use Native\Mobile\Facades\Biometrics;
use Native\Mobile\Facades\Geolocation;
use Native\Mobile\Facades\PushNotifications;
use Native\Mobile\Facades\SecureStorage;
use Native\Mobile\Facades\System;

/**
 * Device integrations screen: biometrics, push, and location.
 * Every native call is wrapped in rescue() so the same screen
 * still renders in a plain browser during development.
 */
class DeviceSettings extends Component
{
    public bool $isNative = false;

    public bool $biometricEnabled = false;

    public ?string $biometricResult = null;

    public ?string $pushToken = null;

    public ?string $location = null;

    public bool $locating = false;

    public function mount(): void
    {
        $this->isNative = (bool) rescue(fn () => System::isMobile(), false, false);
        $this->biometricEnabled = rescue(fn () => SecureStorage::get('biometric_lock') === '1', false, false);
    }

    public function toggleBiometricLock(): void
    {
        if (! $this->isNative) {
            return;
        }

        // Prove the user can pass the biometric check before enabling the lock.
        if (! $this->biometricEnabled) {
            rescue(fn () => Biometrics::prompt(), report: false);

            return;
        }

        rescue(fn () => SecureStorage::set('biometric_lock', '0'), report: false);
        $this->biometricEnabled = false;
        $this->biometricResult = 'Biometric lock disabled.';
    }

    #[OnNative(BiometricCompleted::class)]
    public function handleBiometric(bool $success): void
    {
        if ($success) {
            rescue(fn () => SecureStorage::set('biometric_lock', '1'), report: false);
            $this->biometricEnabled = true;
            $this->biometricResult = 'Biometric lock enabled.';
        } else {
            $this->biometricResult = 'Biometric authentication failed.';
        }
    }

    public function enrollPush(): void
    {
        if (! $this->isNative) {
            return;
        }

        rescue(fn () => PushNotifications::enroll(), report: false);
    }

    #[OnNative(TokenGenerated::class)]
    public function handlePushToken(string $token): void
    {
        // Report the device token to the central backend so it can push to this device.
        rescue(
            fn () => \App\Modules\Mobile\Support\ApiClient::authed()->post('profile/fcm-token', ['token' => $token]),
            report: false,
        );

        $this->pushToken = substr($token, 0, 12).'…';
    }

    public function requestLocation(): void
    {
        if (! $this->isNative) {
            return;
        }

        $this->locating = true;
        rescue(fn () => Geolocation::getCurrentPosition(true), report: false);
    }

    #[OnNative(LocationReceived::class)]
    public function handleLocation(bool $success, ?float $latitude = null, ?float $longitude = null): void
    {
        $this->locating = false;

        $this->location = $success && $latitude !== null
            ? sprintf('%.5f, %.5f', $latitude, $longitude)
            : 'Location unavailable.';
    }

    public function render()
    {
        return view('livewire.mobile.device-settings');
    }
}
