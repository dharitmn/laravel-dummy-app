<x-shop-layout title="Choose a new password" :noindex="true">
    <x-shop-auth-card heading="Choose a new password">
        <form method="POST" action="{{ route('shop.password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', $token) }}">
            <div>
                <x-label for="email" value="Email address" />
                <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email', $email)" required autocomplete="email" /></div>
                <x-input-error :messages="$errors->get('email')" />
                <x-input-error :messages="$errors->get('token')" />
            </div>
            <div>
                <x-label for="password" value="New password" />
                <div class="mt-1"><x-input id="password" name="password" type="password" required autofocus autocomplete="new-password" /></div>
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-label for="password_confirmation" value="Confirm new password" />
                <div class="mt-1"><x-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" /></div>
            </div>
            <x-button class="w-full">Save new password</x-button>
        </form>
    </x-shop-auth-card>
</x-shop-layout>
