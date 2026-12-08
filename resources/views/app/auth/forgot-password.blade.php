<x-app-shell title="Reset your password" :back="route('app.login')" tab="account">
    <p class="mb-4 text-sm text-gray-600">Enter your email and we will send you a link to choose a new password.</p>
    <form method="POST" action="{{ route('app.password.email') }}" class="space-y-4">
        @csrf
        @include('app.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'attrs' => 'autocomplete="email" required'])
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Send reset link</button>
    </form>
</x-app-shell>
