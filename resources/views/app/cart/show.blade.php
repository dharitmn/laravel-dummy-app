<x-app-shell title="Cart" tab="cart" :offline="$offline">
    @php($items = $cart['items'] ?? [])
    @forelse ($items as $item)
        <div class="mb-3 flex gap-3 rounded-xl bg-white p-3 ring-1 ring-gray-100">
            <a href="{{ route('app.products.show', $item['product']['slug']) }}" class="h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-gray-100">
                @if ($item['product']['image'])<img src="{{ $item['product']['image']['url'] }}" alt="" class="h-full w-full object-cover">@endif
            </a>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">{{ $item['product']['name'] }}</p>
                @if ($item['label'])<p class="text-xs text-gray-500">{{ $item['label'] }}</p>@endif
                <p class="mt-1 text-sm"><x-shop-price :amount="$item['unit_price']" :mrp="$item['mrp']" /></p>
                @if ($item['problem'])
                    <p class="mt-1 text-xs font-medium text-red-600">
                        {{ match ($item['problem']) { 'unavailable' => 'No longer available. Remove it to check out.', 'out_of_stock' => 'Out of stock. Remove it to check out.', 'insufficient_stock' => 'Only '.$item['max_quantity'].' left. Lower the quantity.', default => 'Lower the quantity to '.$item['max_quantity'].'.' } }}
                    </p>
                @endif
                <div class="mt-2 flex items-center gap-2">
                    <form method="POST" action="{{ route('app.cart.update', $item['variant_id']) }}" class="flex items-center gap-1">
                        @csrf @method('PUT')
                        <select name="quantity" onchange="this.form.submit()" aria-label="Quantity" class="rounded-lg border border-gray-300 px-2 py-1 text-sm">
                            @foreach (range(1, max(10, $item['quantity'])) as $n)<option value="{{ $n }}" @selected($n === $item['quantity'])>{{ $n }}</option>@endforeach
                        </select>
                        <noscript><button class="text-sm">Update</button></noscript>
                    </form>
                    <form method="POST" action="{{ route('app.cart.remove', $item['variant_id']) }}">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600">Remove</button>
                    </form>
                    <span class="ml-auto text-sm font-semibold">₹{{ number_format((float) $item['line_total'], 2) }}</span>
                </div>
            </div>
        </div>
    @empty
        <div class="py-16 text-center">
            <p class="text-gray-600">Your cart is empty.</p>
            <a href="{{ route('app.home') }}" class="mt-4 inline-block rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white">Start shopping</a>
        </div>
    @endforelse

    @if ($items)
        <div class="mt-4 rounded-xl bg-white p-4 ring-1 ring-gray-100">
            <div class="flex justify-between font-semibold"><span>Subtotal ({{ $cart['item_count'] }} {{ Str::plural('item', $cart['item_count']) }})</span><span>₹{{ number_format((float) $cart['subtotal'], 2) }}</span></div>
            <p class="mt-1 text-xs text-gray-500">Delivery, coupons and GST are worked out at checkout.</p>
            @if ($cart['has_problems'])
                <p class="mt-3 text-sm text-red-600">Fix the items marked above to check out.</p>
            @else
                <a href="{{ route('app.checkout') }}" class="mt-4 block w-full rounded-lg bg-indigo-600 px-4 py-3 text-center font-semibold text-white">Checkout</a>
            @endif
        </div>
    @endif
</x-app-shell>
