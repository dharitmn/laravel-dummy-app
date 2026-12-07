@php($product = $product ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="name" value="Product name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $product?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="slug" value="URL slug" />
        <div class="mt-1"><x-input id="slug" name="slug" :value="old('slug', $product?->slug)" placeholder="Made from the name if empty" /></div>
        <x-input-error :messages="$errors->get('slug')" />
    </div>

    <div>
        <x-label for="category_id" value="Category *" />
        <div class="mt-1">
            <x-select id="category_id" name="category_id" required>
                <option value="">Choose a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ str_repeat('— ', $category->depth) }}{{ $category->name }}{{ $category->is_active ? '' : ' (hidden)' }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('category_id')" />
    </div>

    <div>
        <x-label for="hsn_code_id" value="HSN code (sets the GST rate) *" />
        <div class="mt-1">
            <x-select id="hsn_code_id" name="hsn_code_id" required>
                <option value="">Choose an HSN code</option>
                @foreach ($hsnCodes as $hsnCode)
                    <option value="{{ $hsnCode->id }}" @selected((string) old('hsn_code_id', $product?->hsn_code_id) === (string) $hsnCode->id)>{{ $hsnCode->label() }}{{ $hsnCode->is_active ? '' : ' — inactive' }}</option>
                @endforeach
            </x-select>
        </div>
        @if ($hsnCodes->isEmpty())
            <p class="mt-1 text-xs text-red-600 dark:text-red-400">No active HSN codes. An admin must add one first.</p>
        @endif
        <x-input-error :messages="$errors->get('hsn_code_id')" />
    </div>

    <div>
        <x-label for="brand_id" value="Brand" />
        <div class="mt-1">
            <x-select id="brand_id" name="brand_id">
                <option value="">No brand</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product?->brand_id) === (string) $brand->id)>{{ $brand->name }}{{ $brand->is_active ? '' : ' (inactive)' }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('brand_id')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="description" value="Description" />
        <div class="mt-1"><x-textarea id="description" name="description" rows="6">{{ old('description', $product?->description) }}</x-textarea></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_featured" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_featured" value="1" :checked="(bool) old('is_featured', $product?->is_featured ?? false)" />
            Featured product
        </label>
    </div>
</div>
