<x-shop-account :title="$address ? 'Edit address' : 'Add address'">
    <h1 class="text-2xl font-semibold tracking-tight">{{ $address ? 'Edit address' : 'Add address' }}</h1>

    <form method="POST" action="{{ $address ? route('shop.account.addresses.update', $address) : route('shop.account.addresses.store') }}" class="mt-6 grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf
        @if ($address) @method('PUT') @endif
        @include('shop.partials.address-fields', ['address' => $address, 'states' => $states])

        <div class="space-y-2 sm:col-span-2">
            <input type="hidden" name="is_default_shipping" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_default_shipping" value="1" @checked(old('is_default_shipping', $address?->is_default_shipping)) @disabled($address?->is_default_shipping) class="rounded border-gray-300 text-indigo-600">
                Use as my default delivery address
            </label>
            <input type="hidden" name="is_default_billing" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_default_billing" value="1" @checked(old('is_default_billing', $address?->is_default_billing)) @disabled($address?->is_default_billing) class="rounded border-gray-300 text-indigo-600">
                Use as my default billing address
            </label>
            @if ($address?->is_default_shipping || $address?->is_default_billing)
                <p class="text-xs text-gray-500">To change a default, make another address the default.</p>
            @endif
        </div>

        <div class="flex gap-3 sm:col-span-2">
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save address</button>
            <a href="{{ route('shop.account.addresses.index') }}" class="rounded-md px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Cancel</a>
        </div>
    </form>
</x-shop-account>
