<x-shop-layout title="Sign in" :noindex="true">
    <x-shop-auth-card heading="Sign in">
        <form method="POST" action="{{ route('shop.login.store') }}" class="space-y-5">
            @csrf
            <div>
                <x-label for="email" value="Email address" />
                <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email" /></div>
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-label for="password" value="Password" />
                <div class="mt-1"><x-input id="password" name="password" type="password" required autocomplete="current-password" /></div>
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <x-checkbox name="remember" value="1" />
                    Keep me signed in
                </label>
                <a href="{{ route('shop.password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Forgot password?</a>
            </div>
            <x-button class="w-full">Sign in</x-button>
        </form>

        <x-slot:footer>
            New here? <a href="{{ route('shop.register') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Create an account</a>
        </x-slot:footer>
    </x-shop-auth-card>
</x-shop-layout>
