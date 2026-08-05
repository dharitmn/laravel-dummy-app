@php($user = $user ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $user?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="email" value="Email *" />
        <div class="mt-1"><x-input id="email" name="email" type="email" :value="old('email', $user?->email)" required /></div>
        <x-input-error :messages="$errors->get('email')" />
    </div>

    <div>
        <x-label for="phone" value="Phone" />
        <div class="mt-1"><x-input id="phone" name="phone" :value="old('phone', $user?->phone)" /></div>
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div class="flex items-end pb-2">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <input type="hidden" name="is_active" value="0">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $user?->is_active ?? true)" />
            Active account
        </label>
    </div>

    <div>
        <x-label for="password" :value="$user ? 'New password (leave blank to keep)' : 'Password *'" />
        <div class="mt-1"><x-input id="password" name="password" type="password" autocomplete="new-password" :required="$user === null" /></div>
        <x-input-error :messages="$errors->get('password')" />
    </div>

    <div>
        <x-label for="password_confirmation" value="Confirm password" />
        <div class="mt-1"><x-input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" :required="$user === null" /></div>
    </div>

    <div class="sm:col-span-2">
        <x-label value="Roles" />
        <div class="mt-2 flex flex-wrap gap-4">
            @foreach ($roles as $roleName)
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <x-checkbox name="roles[]" :value="$roleName" :checked="in_array($roleName, old('roles', $user?->roles->pluck('name')->all() ?? []), true)" />
                    {{ ucfirst($roleName) }}
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('roles')" />
    </div>
</div>
