@php($hsnCode = $hsnCode ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="code" value="HSN / SAC code *" />
        <div class="mt-1"><x-input id="code" name="code" inputmode="numeric" maxlength="8" :value="old('code', $hsnCode?->code)" required /></div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">2, 4, 6 or 8 digits.</p>
        <x-input-error :messages="$errors->get('code')" />
    </div>

    <div>
        <x-label for="gst_rate" value="GST rate (%) *" />
        <div class="mt-1"><x-input id="gst_rate" name="gst_rate" type="number" step="0.01" min="0" max="100" :value="old('gst_rate', $hsnCode?->gst_rate)" required /></div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total GST. Checkout splits it into CGST + SGST or charges IGST.</p>
        <x-input-error :messages="$errors->get('gst_rate')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="description" value="Description *" />
        <div class="mt-1"><x-input id="description" name="description" :value="old('description', $hsnCode?->description)" required /></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $hsnCode?->is_active ?? true)" />
            Active (inactive codes cannot be assigned to new products)
        </label>
    </div>
</div>
