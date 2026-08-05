<x-guest-layout title="Sign in">
    <h1 class="mb-6 text-lg font-semibold text-gray-900 dark:text-gray-100">Sign in to your account</h1>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/40 p-3 text-sm text-green-700 dark:text-green-300">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-label for="email" value="Email address" />
            <div class="mt-1">
                <x-input id="email" name="email" type="email" :value="old('email')" required autofocus autocomplete="email" />
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="password" value="Password" />
            <div class="mt-1">
                <x-input id="password" name="password" type="password" required autocomplete="current-password" />
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <x-checkbox name="remember" value="1" />
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Forgot password?</a>
        </div>

        <x-button class="w-full">Sign in</x-button>
    </form>
</x-guest-layout>
