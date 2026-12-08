<x-app-shell :title="$address ? 'Edit address' : 'New address'" :back="route('app.addresses')" tab="account" :nav="false">
    <form method="POST" action="{{ $address ? route('app.addresses.update', $address['id']) : route('app.addresses.store') }}" class="space-y-4">
        @csrf
        @if ($address) @method('PUT') @endif
        @include('app.partials.field', ['name' => 'recipient_name', 'label' => 'Full name', 'value' => $address['recipient_name'] ?? '', 'attrs' => 'autocomplete="name" required'])
        @include('app.partials.field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'tel', 'value' => $address['phone'] ?? '', 'attrs' => 'autocomplete="tel" required'])
        @include('app.partials.field', ['name' => 'line1', 'label' => 'House, building, street', 'value' => $address['line1'] ?? '', 'attrs' => 'autocomplete="address-line1" required'])
        @include('app.partials.field', ['name' => 'line2', 'label' => 'Area (optional)', 'value' => $address['line2'] ?? '', 'attrs' => 'autocomplete="address-line2"'])
        @include('app.partials.field', ['name' => 'landmark', 'label' => 'Landmark (optional)', 'value' => $address['landmark'] ?? ''])
        @include('app.partials.field', ['name' => 'city', 'label' => 'City', 'value' => $address['city'] ?? '', 'attrs' => 'autocomplete="address-level2" required'])
        <div>
            <label for="state_code" class="block text-sm font-medium text-gray-700">State</label>
            <select id="state_code" name="state_code" required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5 {{ $errors->has('state_code') ? 'border-red-500' : '' }}">
                <option value="">Choose a state</option>
                @foreach ($states as $code => $name)
                    <option value="{{ $code }}" @selected(old('state_code', $address['state_code'] ?? '') === (string) $code)>{{ $name }}</option>
                @endforeach
            </select>
            @error('state_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        @include('app.partials.field', ['name' => 'postal_code', 'label' => 'PIN code', 'value' => $address['postal_code'] ?? '', 'attrs' => 'inputmode="numeric" autocomplete="postal-code" required'])
        @include('app.partials.field', ['name' => 'label', 'label' => 'Label, for example Home (optional)', 'value' => $address['label'] ?? ''])
        @include('app.partials.field', ['name' => 'gstin', 'label' => 'GSTIN for business purchases (optional)', 'value' => $address['gstin'] ?? ''])
        @unless ($address['is_default_shipping'] ?? false)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default_shipping" value="1" @checked(old('is_default_shipping')) class="rounded border-gray-300"> Use as my default delivery address</label>
        @endunless
        @unless ($address['is_default_billing'] ?? false)
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default_billing" value="1" @checked(old('is_default_billing')) class="rounded border-gray-300"> Use as my default billing address</label>
        @endunless
        <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white">Save address</button>
    </form>
</x-app-shell>
