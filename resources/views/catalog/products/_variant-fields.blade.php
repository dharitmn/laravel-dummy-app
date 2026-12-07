{{-- Variant fields. $prefix is "variant" for the new-product form (names like variant[sku]) or "" for the variant forms. --}}
@php
    $variant = $variant ?? null;
    $prefix = $prefix ?? '';
    $name = fn (string $field) => $prefix === '' ? $field : "{$prefix}[{$field}]";
    $key = fn (string $field) => $prefix === '' ? $field : "{$prefix}.{$field}";
    $idPrefix = $idPrefix ?? 'variant';
    $selectedValues = collect(old($key('attribute_value_ids'), $variant?->attributeValues->pluck('id')->all() ?? []))->map(fn ($id) => (string) $id)->all();
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
    <div>
        <x-label :for="$idPrefix.'-sku'" value="SKU *" />
        <div class="mt-1"><x-input :id="$idPrefix.'-sku'" :name="$name('sku')" :value="old($key('sku'), $variant?->sku)" class="uppercase" required /></div>
        <x-input-error :messages="$errors->get($key('sku'))" />
    </div>

    <div>
        <x-label :for="$idPrefix.'-price'" value="Selling price (₹) *" />
        <div class="mt-1"><x-input :id="$idPrefix.'-price'" :name="$name('price')" type="number" step="0.01" min="0.01" :value="old($key('price'), $variant?->price)" required /></div>
        <x-input-error :messages="$errors->get($key('price'))" />
    </div>

    <div>
        <x-label :for="$idPrefix.'-mrp'" value="MRP (₹)" />
        <div class="mt-1"><x-input :id="$idPrefix.'-mrp'" :name="$name('mrp')" type="number" step="0.01" min="0" :value="old($key('mrp'), $variant?->mrp)" /></div>
        <x-input-error :messages="$errors->get($key('mrp'))" />
    </div>

    <div>
        <x-label :for="$idPrefix.'-weight'" value="Weight (grams)" />
        <div class="mt-1"><x-input :id="$idPrefix.'-weight'" :name="$name('weight_grams')" type="number" step="1" min="0" :value="old($key('weight_grams'), $variant?->weight_grams)" /></div>
        <x-input-error :messages="$errors->get($key('weight_grams'))" />
    </div>

    @foreach ($attributes as $attribute)
        @continue($attribute->values->isEmpty())
        <div>
            <x-label :for="$idPrefix.'-attr-'.$attribute->id" :value="$attribute->name" />
            <div class="mt-1">
                <x-select :id="$idPrefix.'-attr-'.$attribute->id" :name="$name('attribute_value_ids').'[]'">
                    <option value="">—</option>
                    @foreach ($attribute->values as $value)
                        <option value="{{ $value->id }}" @selected(in_array((string) $value->id, $selectedValues, true))>{{ $value->value }}</option>
                    @endforeach
                </x-select>
            </div>
        </div>
    @endforeach
</div>
<x-input-error :messages="collect([$errors->get($key('attribute_value_ids')), $errors->get($key('attribute_value_ids').'.*')])->flatten()->all()" />
