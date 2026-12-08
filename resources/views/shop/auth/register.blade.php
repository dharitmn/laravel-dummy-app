<x-shop-layout title="Create account" :noindex="true">
    <x-shop-auth-card heading="Create your account">
        <form method="POST" action="{{ route('shop.register.store') }}" class="space-y-5">
            @csrf
            <div>
                <x-label for="name" value="Full name" />
                <div class="mt-1"><x-input id="name" name="name" :value="old('name')" required autofocus autocomplete="name" maxlength="120" /></div>
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div>
                <x-label for="email" value="Email address" />
                <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email')" required autocomplete="email" /></div>
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-label for="phone" value="Mobile number (optional)" />
                <div class="mt-1"><x-input id="phone" name="phone" type="tel" :value="old('phone')" autocomplete="tel" maxlength="20" /></div>
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-label for="password" value="Password" />
                <div class="mt-1"><x-input id="password" name="password" type="password" required autocomplete="new-password" /></div>
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-label for="password_confirmation" value="Confirm password" />
                <div class="mt-1"><x-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" /></div>
            </div>
            <x-button class="w-full">Create account</x-button>
        </form>

        <x-slot:footer>
            Already have an account? <a href="{{ route('shop.login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Sign in</a>
        </x-slot:footer>
    </x-shop-auth-card>
</x-shop-layout>
