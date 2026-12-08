<x-shop-account title="Profile and password">
    <h1 class="text-2xl font-semibold tracking-tight">Profile and password</h1>

    <form method="POST" action="{{ route('shop.account.profile.update') }}" class="mt-6 max-w-md space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
            <input id="name" name="name" type="text" required maxlength="120" autocomplete="name" value="{{ old('name', $shopper->name) }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input id="email" type="email" value="{{ $shopper->email }}" disabled class="mt-1 block w-full rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500">
            <p class="mt-1 text-xs text-gray-500">Contact us to change the email you sign in with.</p>
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-gray-700">Phone <span class="text-gray-400">(optional)</span></label>
            <input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" value="{{ old('phone', $shopper->phone) }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            <x-input-error :messages="$errors->get('phone')" />
        </div>
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save profile</button>
    </form>

    <h2 class="mt-10 text-lg font-medium">Change password</h2>
    <form method="POST" action="{{ route('shop.account.password.update') }}" class="mt-4 max-w-md space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="current_password" class="block text-sm font-medium text-gray-700">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            <x-input-error :messages="$errors->get('current_password')" />
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Change password</button>
    </form>
</x-shop-account>
