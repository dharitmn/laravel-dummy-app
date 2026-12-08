<x-app-shell title="Profile" :back="route('app.account')" tab="account">
    <form method="POST" action="{{ route('app.profile.update') }}" class="space-y-4 rounded-xl bg-white p-4 ring-1 ring-gray-100">
        @csrf @method('PUT')
        <p class="text-sm text-gray-600">{{ $account['email'] ?? '' }}</p>
        @include('app.partials.field', ['name' => 'name', 'label' => 'Full name', 'value' => $account['name'] ?? '', 'attrs' => 'autocomplete="name" required'])
        @include('app.partials.field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'tel', 'value' => $account['phone'] ?? '', 'attrs' => 'autocomplete="tel"'])
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Save profile</button>
    </form>

    <form method="POST" action="{{ route('app.profile.password') }}" class="mt-6 space-y-4 rounded-xl bg-white p-4 ring-1 ring-gray-100">
        @csrf @method('PUT')
        <p class="font-semibold">Change password</p>
        @include('app.partials.field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'bag' => 'password', 'attrs' => 'autocomplete="current-password" required'])
        @include('app.partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'bag' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        @include('app.partials.field', ['name' => 'password_confirmation', 'label' => 'Confirm new password', 'type' => 'password', 'bag' => 'password', 'attrs' => 'autocomplete="new-password" required'])
        <button class="w-full rounded-lg border border-gray-300 px-4 py-3 font-semibold">Change password</button>
    </form>
</x-app-shell>
