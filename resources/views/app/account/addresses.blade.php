<x-app-shell title="Addresses" :back="route('app.account')" tab="account" :offline="$offline">
    <a href="{{ route('app.addresses.create') }}" class="mb-4 block rounded-lg bg-indigo-600 px-4 py-3 text-center font-semibold text-white">Add an address</a>
    @forelse ($addresses as $address)
        <div class="mb-3 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
            <p class="font-medium">{{ $address['recipient_name'] }}@if ($address['label']) · {{ $address['label'] }}@endif</p>
            <p class="mt-1 text-gray-700">{{ $address['line1'] }}@if ($address['line2']), {{ $address['line2'] }}@endif, {{ $address['city'] }}, {{ $address['state'] }} {{ $address['postal_code'] }}</p>
            <p class="text-gray-700">{{ $address['phone'] }}</p>
            @if ($address['is_default_shipping'])<p class="mt-1 text-xs font-medium text-indigo-600">Default delivery address</p>@endif
            <div class="mt-3 flex gap-4">
                <a href="{{ route('app.addresses.edit', $address['id']) }}" class="font-medium text-indigo-600">Edit</a>
                <form method="POST" action="{{ route('app.addresses.destroy', $address['id']) }}" onsubmit="return confirm('Delete this address?')">
                    @csrf @method('DELETE')
                    <button class="font-medium text-red-600">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <p class="py-12 text-center text-gray-600">No saved addresses yet.</p>
    @endforelse
</x-app-shell>
