<div class="space-y-4">
    @unless ($isNative)
        <div class="rounded-md bg-yellow-50 dark:bg-yellow-900/40 p-3 text-sm text-yellow-800 dark:text-yellow-300">
            Device features (biometrics, push, location) are available inside the mobile app only.
        </div>
    @endunless

    {{-- Biometric lock --}}
    <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">Biometric lock</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Require Face ID / fingerprint to open the app</p>
            </div>
            <x-button type="button" :variant="$biometricEnabled ? 'danger' : 'primary'" wire:click="toggleBiometricLock" :disabled="! $isNative">
                {{ $biometricEnabled ? 'Disable' : 'Enable' }}
            </x-button>
        </div>
        @if ($biometricResult)
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $biometricResult }}</p>
        @endif
    </div>

    {{-- Push notifications --}}
    <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">Push notifications</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ $pushToken ? "Enrolled (token {$pushToken})" : 'Get notified about assignments and updates' }}
                </p>
            </div>
            <x-button type="button" wire:click="enrollPush" :disabled="! $isNative">Enroll</x-button>
        </div>
    </div>

    {{-- Location --}}
    <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">Current location</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    @if ($locating)
                        Locating…
                    @else
                        {{ $location ?? 'Tap to fetch your GPS position' }}
                    @endif
                </p>
            </div>
            <x-button type="button" variant="secondary" wire:click="requestLocation" :disabled="! $isNative">
                <span wire:loading.remove wire:target="requestLocation">Locate</span>
                <span wire:loading wire:target="requestLocation">…</span>
            </x-button>
        </div>
    </div>
</div>
