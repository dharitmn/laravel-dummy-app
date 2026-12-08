<x-app-shell title="Choose a new password" :back="route('app.login')" tab="account">
    <form method="POST" action="{{ route('app.password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('app.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $email, 'attrs' => 'autocomplete="email" required'])
        @include('app.partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        @include('app.partials.field', ['name' => 'password_confirmation', 'label' => 'Confirm new password', 'type' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Save password</button>
    </form>
</x-app-shell>
