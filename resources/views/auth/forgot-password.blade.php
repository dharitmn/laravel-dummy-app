<x-guest-layout title="Forgot password">
    <h1 class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">Reset your password</h1>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        Enter your email address and we will send you a link to reset your password.
    </p>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/40 p-3 text-sm text-green-700 dark:text-green-300">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-label for="email" value="Email address" />
            <div class="mt-1">
                <x-input id="email" name="email" type="email" :value="old('email')" required autofocus />
            </div>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-button class="w-full">Email reset link</x-button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Back to sign in</a>
        </p>
    </form>
</x-guest-layout>
