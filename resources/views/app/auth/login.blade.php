<x-app-shell title="Sign in" tab="account">
    <form method="POST" action="{{ route('app.login.store') }}" class="space-y-4">
        @csrf
        @include('app.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'attrs' => 'autocomplete="email" required'])
        @include('app.partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'attrs' => 'autocomplete="current-password" required'])
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Sign in</button>
    </form>
    <div class="mt-6 space-y-3 text-center text-sm">
        <a href="{{ route('app.password.request') }}" class="block font-medium text-indigo-600">Forgot your password?</a>
        <p class="text-gray-600">New here? <a href="{{ route('app.register') }}" class="font-medium text-indigo-600">Create an account</a></p>
    </div>
</x-app-shell>
