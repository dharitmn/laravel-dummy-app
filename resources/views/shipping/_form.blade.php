@php($method = $method ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <x-label for="name" value="Name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $method?->name)" required placeholder="Standard delivery" /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="code" value="Code" />
        <div class="mt-1"><x-input id="code" name="code" :value="old('code', $method?->code)" placeholder="Made from the name if empty" /></div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Used by the app and on orders. Avoid changing it once orders use it.</p>
        <x-input-error :messages="$errors->get('code')" />
    </div>

    <div>
        <x-label for="rate" value="Charge (₹) *" />
        <div class="mt-1"><x-input id="rate" name="rate" type="number" step="0.01" min="0" :value="old('rate', $method?->rate ?? '0.00')" required /></div>
        <x-input-error :messages="$errors->get('rate')" />
    </div>

    <div>
        <x-label for="free_over_amount" value="Free when the order reaches (₹)" />
        <div class="mt-1"><x-input id="free_over_amount" name="free_over_amount" type="number" step="0.01" min="0" :value="old('free_over_amount', $method?->free_over_amount)" placeholder="Leave empty for no free shipping" /></div>
        <x-input-error :messages="$errors->get('free_over_amount')" />
    </div>

    <div>
        <x-label for="delivery_estimate" value="Delivery estimate" />
        <div class="mt-1"><x-input id="delivery_estimate" name="delivery_estimate" :value="old('delivery_estimate', $method?->delivery_estimate)" placeholder="3–5 working days" /></div>
        <x-input-error :messages="$errors->get('delivery_estimate')" />
    </div>

    <div>
        <x-label for="driver" value="Pricing *" />
        <div class="mt-1">
            <x-select id="driver" name="driver">
                @foreach (array_keys(config('shop.shipping_drivers')) as $driver)
                    <option value="{{ $driver }}" @selected(old('driver', $method?->driver ?? 'flat') === $driver)>{{ $driver === 'flat' ? 'Flat rate' : $driver }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('driver')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="description" value="Description" />
        <div class="mt-1"><x-input id="description" name="description" :value="old('description', $method?->description)" /></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <div>
        <x-label for="position" value="Position" />
        <div class="mt-1"><x-input id="position" name="position" type="number" min="0" :value="old('position', $method?->position ?? 0)" /></div>
        <x-input-error :messages="$errors->get('position')" />
    </div>

    <div class="flex flex-col justify-end gap-3">
        <input type="hidden" name="is_cod_available" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_cod_available" value="1" :checked="(bool) old('is_cod_available', $method?->is_cod_available ?? true)" />
            Cash on delivery allowed
        </label>
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <x-checkbox name="is_active" value="1" :checked="(bool) old('is_active', $method?->is_active ?? true)" />
            Active
        </label>
    </div>
</div>
<p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
    GST on shipping follows Settings → Tax (shipping GST rate). Charges here are entered without that GST.
</p>
