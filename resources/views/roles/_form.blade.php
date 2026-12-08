@php($role = $role ?? null)

<div class="space-y-6">
    <div class="max-w-sm">
        <x-label for="name" value="Role name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $role?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label value="Permissions" />
        <div class="mt-3 space-y-4">
            @foreach ($permissions as $group => $names)
                <fieldset class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                    <legend class="px-2 text-sm font-semibold capitalize text-gray-900 dark:text-gray-100">{{ str($group === 'shoppers' ? 'customers' : $group)->replace('_', ' ') }}</legend>
                    <div class="flex flex-wrap gap-x-6 gap-y-2">
                        @foreach ($names as $name)
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <x-checkbox name="permissions[]" :value="$name" :checked="in_array($name, old('permissions', $role?->permissions->pluck('name')->all() ?? []), true)" />
                                {{ str($name)->after('.') }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('permissions')" />
    </div>
</div>
