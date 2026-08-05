<x-guest-layout title="Verify email">
    <h1 class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">Verify your email address</h1>
    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
        We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.
        Click the link in that email to continue. Didn't get it?
    </p>

    @if (session('status') === 'verification-link-sent')
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/40 p-3 text-sm text-green-700 dark:text-green-300">
            A new verification link has been sent.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button class="w-full">Resend verification email</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="secondary" class="w-full">Log out</x-button>
        </form>
    </div>
</x-guest-layout>
