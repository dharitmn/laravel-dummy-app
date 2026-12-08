@php($category = $category ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $category?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="slug" value="URL slug" />
        <div class="mt-1"><x-input id="slug" name="slug" :value="old('slug', $category?->slug)" placeholder="Made from the name if empty" /></div>
        <x-input-error :messages="$errors->get('slug')" />
    </div>

    <div>
        <x-label for="parent_id" value="Parent category" />
        <div class="mt-1">
            <x-select id="parent_id" name="parent_id">
                <option value="">— Top level —</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id) === (string) $parent->id)>{{ str_repeat('— ', $parent->depth) }}{{ $parent->name }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('parent_id')" />
    </div>

    <div>
        <x-label for="position" value="Position" />
        <div class="mt-1"><x-input id="position" name="position" type="number" min="0" :value="old('position', $category?->position ?? 0)" /></div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Lower numbers are listed first.</p>
        <x-input-error :messages="$errors->get('position')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="description" value="Description" />
        <div class="mt-1"><x-textarea id="description" name="description" rows="3">{{ old('description', $category?->description) }}</x-textarea></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $category?->is_active ?? true)" />
            Active (hidden categories and their products are not shown to customers)
        </label>
    </div>
</div>
