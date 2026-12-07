@php($attribute = $attribute ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $attribute?->name)" placeholder="Size" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="slug" value="Slug" />
        <div class="mt-1"><x-input id="slug" name="slug" :value="old('slug', $attribute?->slug)" placeholder="Made from the name if empty" /></div>
        <x-input-error :messages="$errors->get('slug')" />
    </div>

    <div>
        <x-label for="position" value="Position" />
        <div class="mt-1"><x-input id="position" name="position" type="number" min="0" :value="old('position', $attribute?->position ?? 0)" /></div>
        <x-input-error :messages="$errors->get('position')" />
    </div>
</div>
