<x-app-shell title="Wishlist" tab="wishlist" :offline="$offline">
    @forelse ($items as $item)
        <div class="mb-3 flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-gray-100">
            <div class="min-w-0 flex-1">
                @if ($item['available'] && isset($item['product']['slug']))
                    <a href="{{ route('app.products.show', $item['product']['slug']) }}" class="block truncate font-medium">{{ $item['product']['name'] }}</a>
                @else
                    <p class="truncate font-medium text-gray-500">{{ $item['product']['name'] }}</p>
                    <p class="text-xs text-red-600">No longer available</p>
                @endif
                @if ($item['variant'])
                    <p class="text-xs text-gray-500">{{ $item['variant']['label'] }} · ₹{{ number_format((float) $item['variant']['price'], 2) }}{{ $item['variant']['in_stock'] ? '' : ' · Out of stock' }}</p>
                @endif
            </div>
            @if ($item['available'] && $item['variant'] && $item['variant']['in_stock'])
                <form method="POST" action="{{ route('app.cart.add') }}">
                    @csrf
                    <input type="hidden" name="variant_id" value="{{ $item['variant']['id'] }}">
                    <input type="hidden" name="quantity" value="1">
                    <button class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Add</button>
                </form>
            @endif
            <form method="POST" action="{{ route('app.wishlist.destroy', $item['id']) }}">
                @csrf @method('DELETE')
                <button class="p-2 text-gray-400" aria-label="Remove from wishlist">✕</button>
            </form>
        </div>
    @empty
        <p class="py-16 text-center text-gray-600">Nothing saved yet. Tap “Save to wishlist” on a product.</p>
    @endforelse
</x-app-shell>
