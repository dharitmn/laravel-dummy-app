<x-mobile-layout title="Sign in" :show-nav="false">
    <div class="flex flex-col justify-center py-10">
        <div class="mb-8 flex flex-col items-center gap-2">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-2xl font-bold text-white">{{ str(config('app.name'))->substr(0, 1) }}</span>
            <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ config('app.name') }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Sign in to continue</p>
        </div>

        <form method="POST" action="{{ route('mobile.login.store') }}" class="space-y-4">
            @csrf

            <div>
                <x-label for="email" value="Email" />
                <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email')" required autocomplete="email" /></div>
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <x-label for="password" value="Password" />
                <div class="mt-1"><x-input id="password" name="password" type="password" required autocomplete="current-password" /></div>
                <x-input-error :messages="$errors->get('password')" />
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <x-checkbox name="remember" value="1" checked />
                Keep me signed in
            </label>

            <x-button class="w-full py-3">Sign in</x-button>
        </form>
    </div>
</x-mobile-layout>
