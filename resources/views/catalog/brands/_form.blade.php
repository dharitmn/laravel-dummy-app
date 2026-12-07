@php($brand = $brand ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $brand?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="slug" value="URL slug" />
        <div class="mt-1"><x-input id="slug" name="slug" :value="old('slug', $brand?->slug)" placeholder="Made from the name if empty" /></div>
        <x-input-error :messages="$errors->get('slug')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="logo" value="Logo" />
        @if ($brand?->logoUrl())
            <div class="mt-2 flex items-center gap-4">
                <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }} logo" class="h-12 w-auto rounded bg-white p-1 ring-1 ring-gray-200">
                <input type="hidden" name="remove_logo" value="0">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <x-checkbox name="remove_logo" value="1" /> Remove logo
                </label>
            </div>
        @endif
        <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block text-sm text-gray-700 dark:text-gray-300">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JPG, PNG or WebP, up to {{ intdiv(config('catalog.image_max_kb'), 1024) }} MB.</p>
        <x-input-error :messages="$errors->get('logo')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $brand?->is_active ?? true)" />
            Active
        </label>
    </div>
</div>
