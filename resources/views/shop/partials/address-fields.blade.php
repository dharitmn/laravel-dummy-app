{{-- Shopper address fields (ShopperAddressRequest). $address is optional, for editing. --}}
@php($value = fn (string $field) => old($field, isset($address) ? $address->{$field} : null))

<div>
    <label for="recipient_name" class="block text-sm font-medium text-gray-700">Full name</label>
    <input id="recipient_name" name="recipient_name" type="text" required maxlength="120" autocomplete="name" value="{{ $value('recipient_name') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('recipient_name')" />
</div>
<div>
    <label for="phone" class="block text-sm font-medium text-gray-700">Mobile number</label>
    <input id="phone" name="phone" type="tel" required inputmode="numeric" autocomplete="tel-national" placeholder="10-digit mobile" value="{{ $value('phone') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('phone')" />
</div>
<div class="sm:col-span-2">
    <label for="line1" class="block text-sm font-medium text-gray-700">Address line 1</label>
    <input id="line1" name="line1" type="text" required maxlength="255" autocomplete="address-line1" placeholder="House no., building, street" value="{{ $value('line1') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('line1')" />
</div>
<div>
    <label for="line2" class="block text-sm font-medium text-gray-700">Address line 2 <span class="text-gray-400">(optional)</span></label>
    <input id="line2" name="line2" type="text" maxlength="255" autocomplete="address-line2" placeholder="Area, locality" value="{{ $value('line2') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('line2')" />
</div>
<div>
    <label for="landmark" class="block text-sm font-medium text-gray-700">Landmark <span class="text-gray-400">(optional)</span></label>
    <input id="landmark" name="landmark" type="text" maxlength="255" value="{{ $value('landmark') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('landmark')" />
</div>
<div>
    <label for="city" class="block text-sm font-medium text-gray-700">City</label>
    <input id="city" name="city" type="text" required maxlength="100" autocomplete="address-level2" value="{{ $value('city') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('city')" />
</div>
<div>
    <label for="postal_code" class="block text-sm font-medium text-gray-700">PIN code</label>
    <input id="postal_code" name="postal_code" type="text" required inputmode="numeric" maxlength="6" autocomplete="postal-code" value="{{ $value('postal_code') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('postal_code')" />
</div>
<div>
    <label for="state_code" class="block text-sm font-medium text-gray-700">State</label>
    <select id="state_code" name="state_code" required class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
        <option value="">Choose a state</option>
        @foreach ($states as $code => $name)
            <option value="{{ $code }}" @selected((string) $value('state_code') === (string) $code)>{{ $name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('state_code')" />
</div>
<div>
    <label for="label" class="block text-sm font-medium text-gray-700">Label <span class="text-gray-400">(optional)</span></label>
    <input id="label" name="label" type="text" maxlength="40" placeholder="Home, Office" value="{{ $value('label') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
    <x-input-error :messages="$errors->get('label')" />
</div>
<div class="sm:col-span-2">
    <label for="gstin" class="block text-sm font-medium text-gray-700">GSTIN <span class="text-gray-400">(optional, for business purchases)</span></label>
    <input id="gstin" name="gstin" type="text" maxlength="15" value="{{ $value('gstin') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm uppercase">
    <x-input-error :messages="$errors->get('gstin')" />
</div>
