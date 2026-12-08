<x-shop-layout title="Forgot password" :noindex="true">
    <x-shop-auth-card heading="Reset your password">
        <p class="mb-5 text-sm text-gray-600">Enter the email address of your account and we will send you a link to choose a new password.</p>
        <form method="POST" action="{{ route('shop.password.email') }}" class="space-y-5">
            @csrf
            <div>
                <x-label for="email" value="Email address" />
                <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email" /></div>
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <x-button class="w-full">Send reset link</x-button>
        </form>

        <x-slot:footer>
            <a href="{{ route('shop.login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Back to sign in</a>
        </x-slot:footer>
    </x-shop-auth-card>
</x-shop-layout>
