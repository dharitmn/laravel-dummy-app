<x-guest-layout title="Reset password">
    <h1 class="mb-6 text-lg font-semibold text-gray-900 dark:text-gray-100">Choose a new password</h1>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-label for="email" value="Email address" />
            <div class="mt-1">
                <x-input id="email" name="email" type="email" :value="old('email', $request->query('email'))" required autofocus />
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="password" value="New password" />
            <div class="mt-1">
                <x-input id="password" name="password" type="password" required autocomplete="new-password" />
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-label for="password_confirmation" value="Confirm new password" />
            <div class="mt-1">
                <x-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
            </div>
        </div>

        <x-button class="w-full">Reset password</x-button>
    </form>
</x-guest-layout>
