<x-app-shell title="Create an account" :back="route('app.login')" tab="account">
    <form method="POST" action="{{ route('app.register.store') }}" class="space-y-4">
        @csrf
        @include('app.partials.field', ['name' => 'name', 'label' => 'Full name', 'attrs' => 'autocomplete="name" required'])
        @include('app.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'attrs' => 'autocomplete="email" required'])
        @include('app.partials.field', ['name' => 'phone', 'label' => 'Mobile number (optional)', 'type' => 'tel', 'attrs' => 'autocomplete="tel"'])
        @include('app.partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        @include('app.partials.field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Create account</button>
    </form>
</x-app-shell>
