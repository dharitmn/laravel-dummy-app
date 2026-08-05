<x-app-layout title="My profile">
    <div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card title="Profile information">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="flex items-center gap-4">
                    @if ($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="Avatar" class="h-16 w-16 rounded-full object-cover">
                    @else
                        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900 text-xl font-medium text-indigo-700 dark:text-indigo-300">
                            {{ str($user->name)->substr(0, 1)->upper() }}
                        </span>
                    @endif
                    <div>
                        <x-label for="avatar" value="Avatar" />
                        <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1 block text-sm text-gray-500 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 dark:file:bg-indigo-900 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-indigo-700 dark:file:text-indigo-300">
                        <x-input-error :messages="$errors->get('avatar')" />
                    </div>
                </div>

                <div>
                    <x-label for="name" value="Name" />
                    <div class="mt-1"><x-input id="name" name="name" :value="old('name', $user->name)" required /></div>
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-label for="email" value="Email" />
                    <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email', $user->email)" required /></div>
                    <x-input-error :messages="$errors->get('email')" />
                    @if (! $user->hasVerifiedEmail())
                        <p class="mt-1 text-sm text-yellow-600 dark:text-yellow-400">Your email address is unverified.</p>
                    @endif
                </div>

                <div>
                    <x-label for="phone" value="Phone" />
                    <div class="mt-1"><x-input id="phone" name="phone" :value="old('phone', $user->phone)" /></div>
                    <x-input-error :messages="$errors->get('phone')" />
                </div>

                <div class="flex justify-end">
                    <x-button>Save profile</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Change password">
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <x-label for="current_password" value="Current password" />
                    <div class="mt-1"><x-input id="current_password" name="current_password" type="password" autocomplete="current-password" required /></div>
                    <x-input-error :messages="$errors->get('current_password')" />
                </div>

                <div>
                    <x-label for="password" value="New password" />
                    <div class="mt-1"><x-input id="password" name="password" type="password" autocomplete="new-password" required /></div>
                    <x-input-error :messages="$errors->get('password')" />
                </div>

                <div>
                    <x-label for="password_confirmation" value="Confirm new password" />
                    <div class="mt-1"><x-input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required /></div>
                </div>

                <div class="flex justify-end">
                    <x-button>Change password</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
