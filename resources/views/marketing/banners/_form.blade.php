@php
    $banner = $banner ?? null;
    $tz = config('shop.timezone');
    $local = fn ($date) => $date?->timezone($tz)->format('Y-m-d\TH:i');
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="title" value="Title *" />
        <div class="mt-1"><x-input id="title" name="title" :value="old('title', $banner?->title)" required maxlength="120" /></div>
        <x-input-error :messages="$errors->get('title')" />
    </div>

    <div>
        <x-label for="subtitle" value="Subtitle" />
        <div class="mt-1"><x-input id="subtitle" name="subtitle" :value="old('subtitle', $banner?->subtitle)" /></div>
        <x-input-error :messages="$errors->get('subtitle')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="image" :value="$banner ? 'Replace image' : 'Image *'" />
        @if ($banner)
            <img src="{{ $banner->imageUrl() }}" alt="" class="mt-1 h-24 rounded object-cover">
        @endif
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" @required(! $banner)
            class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 dark:file:bg-indigo-500/10 dark:file:text-indigo-400">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JPG, PNG or WebP, up to {{ intdiv(config('catalog.image_max_kb'), 1024) }} MB. A wide image (about 3:1) suits phones and the website.</p>
        <x-input-error :messages="$errors->get('image')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="link_url" value="Link" />
        <div class="mt-1"><x-input id="link_url" name="link_url" :value="old('link_url', $banner?->link_url)" placeholder="/products/blue-shirt or https://…" /></div>
        <x-input-error :messages="$errors->get('link_url')" />
    </div>

    <div>
        <x-label for="starts_at" value="Starts ({{ $tz }})" />
        <div class="mt-1"><x-input id="starts_at" name="starts_at" type="datetime-local" :value="old('starts_at', $local($banner?->starts_at))" /></div>
        <x-input-error :messages="$errors->get('starts_at')" />
    </div>

    <div>
        <x-label for="ends_at" value="Ends ({{ $tz }})" />
        <div class="mt-1"><x-input id="ends_at" name="ends_at" type="datetime-local" :value="old('ends_at', $local($banner?->ends_at))" /></div>
        <x-input-error :messages="$errors->get('ends_at')" />
    </div>

    <div>
        <x-label for="position" value="Position" />
        <div class="mt-1"><x-input id="position" name="position" type="number" min="0" :value="old('position', $banner?->position ?? 0)" /></div>
        <x-input-error :messages="$errors->get('position')" />
    </div>

    <div class="flex items-end">
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $banner?->is_active ?? true)" />
            Active
        </label>
    </div>
</div>
