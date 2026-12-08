<x-shop-account title="Addresses">
    <div class="flex items-baseline justify-between">
        <h1 class="text-2xl font-semibold tracking-tight">Addresses</h1>
        <a href="{{ route('shop.account.addresses.create') }}" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">Add address</a>
    </div>

    @if ($addresses->isEmpty())
        <p class="mt-6 text-sm text-gray-600">No saved addresses yet.</p>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($addresses as $address)
                <li class="rounded-lg border border-gray-200 p-4 text-sm">
                    <p class="font-medium">
                        {{ $address->recipient_name }}
                        @if ($address->label)<span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600">{{ $address->label }}</span>@endif
                    </p>
                    <p class="mt-1 text-gray-600">{{ collect([$address->line1, $address->line2, $address->landmark, $address->city])->filter()->implode(', ') }}</p>
                    <p class="text-gray-600">{{ $states[$address->state_code] ?? $address->state_code }} {{ $address->postal_code }}</p>
                    <p class="text-gray-500">Phone {{ $address->phone }}@if ($address->gstin) · GSTIN {{ $address->gstin }}@endif</p>
                    <p class="mt-2 flex flex-wrap gap-2 text-xs">
                        @if ($address->is_default_shipping)<span class="rounded-full bg-indigo-50 px-2 py-0.5 text-indigo-700">Default delivery</span>@endif
                        @if ($address->is_default_billing)<span class="rounded-full bg-indigo-50 px-2 py-0.5 text-indigo-700">Default billing</span>@endif
                    </p>
                    <div class="mt-3 flex gap-3">
                        <a href="{{ route('shop.account.addresses.edit', $address) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Edit</a>
                        <form method="POST" action="{{ route('shop.account.addresses.destroy', $address) }}" onsubmit="return confirm('Delete this address?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-medium text-red-600 hover:text-red-500">Delete</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-shop-account>
