@php
    $problem = fn (array $line) => match ($line['problem']) {
        'unavailable' => 'This item is no longer available. Remove it to continue.',
        'out_of_stock' => 'Out of stock. Remove it to continue.',
        'insufficient_stock' => 'Not enough in stock: you can buy up to '.$line['max_quantity'].' now. Lower the quantity to continue.',
        'over_limit' => 'You can buy at most '.$line['max_quantity'].' of this item per order. Lower the quantity to continue.',
        default => 'This item needs attention.',
    };
@endphp

<x-shop-layout title="Your cart" :noindex="true">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">Your cart</h1>

        @if ($cart['items'] === [])
            <div class="mt-6 rounded-lg border border-dashed border-gray-300 p-10 text-center">
                <p class="text-sm text-gray-600">Your cart is empty.</p>
                <a href="{{ route('shop.products.index') }}" class="mt-4 inline-block rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Browse products</a>
            </div>
        @else
            <div class="mt-6 grid gap-8 lg:grid-cols-3">
                <ul class="divide-y divide-gray-200 border-y border-gray-200 lg:col-span-2" aria-label="Items in your cart">
                    @foreach ($cart['items'] as $line)
                        <li class="flex gap-4 py-5">
                            <div class="h-24 w-24 shrink-0 overflow-hidden rounded-md bg-gray-100">
                                @if ($line['product']['image'] ?? null)
                                    <img src="{{ $line['product']['image']['url'] }}" alt="{{ $line['product']['image']['alt'] }}" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col">
                                <div class="flex justify-between gap-4">
                                    <div>
                                        @if ($line['product'] && $line['problem'] !== 'unavailable')
                                            <a href="{{ route('shop.products.show', $line['product']['slug']) }}" class="font-medium text-gray-900 hover:text-indigo-600">{{ $line['product']['name'] }}</a>
                                        @else
                                            <span class="font-medium text-gray-900">{{ $line['product']['name'] ?? 'Item' }}</span>
                                        @endif
                                        @if ($line['label'] && $line['label'] !== 'Default')
                                            <p class="text-sm text-gray-500">{{ $line['label'] }}</p>
                                        @endif
                                        @if ($line['unit_price'] !== null)
                                            <p class="mt-1 text-sm"><x-shop-price :amount="$line['unit_price']" :mrp="$line['mrp']" class="font-normal" /> each</p>
                                        @endif
                                    </div>
                                    @if ($line['line_total'] !== null)
                                        <p class="font-semibold">₹{{ number_format((float) $line['line_total'], 2) }}</p>
                                    @endif
                                </div>

                                @if ($line['problem'])
                                    <p class="mt-2 text-sm font-medium text-red-600" role="alert">{{ $problem($line) }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap items-end gap-3">
                                    @if ($line['variant_id'] && $line['problem'] !== 'unavailable' && $line['max_quantity'] > 0)
                                        <form method="POST" action="{{ route('shop.cart.update', $line['variant_id']) }}" class="flex items-end gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label for="qty-{{ $line['variant_id'] }}" class="block text-xs text-gray-500">Quantity</label>
                                                <input id="qty-{{ $line['variant_id'] }}" name="quantity" type="number" min="0" max="{{ $line['max_quantity'] }}" value="{{ min($line['quantity'], $line['max_quantity']) }}"
                                                    class="mt-1 block w-20 rounded-md border border-gray-300 px-3 py-2 text-sm">
                                            </div>
                                            <button type="submit" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Update</button>
                                        </form>
                                    @else
                                        <p class="text-sm text-gray-500">Quantity: {{ $line['quantity'] }}</p>
                                    @endif
                                    @if ($line['variant_id'])
                                        <form method="POST" action="{{ route('shop.cart.remove', $line['variant_id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-2 text-sm font-medium text-red-600 hover:text-red-500">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <section aria-labelledby="summary-heading" class="h-fit rounded-lg bg-gray-50 p-6">
                    <h2 id="summary-heading" class="text-lg font-medium">Order summary</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Items</dt>
                            <dd>{{ $cart['item_count'] }}</dd>
                        </div>
                        <div class="flex justify-between text-base font-semibold">
                            <dt>Subtotal</dt>
                            <dd>₹{{ number_format((float) $cart['subtotal'], 2) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-2 text-xs text-gray-500">Shipping, GST and coupons are worked out at checkout.</p>

                    @if ($cart['has_problems'])
                        <p class="mt-4 text-sm font-medium text-red-600">Fix the items marked above to check out.</p>
                    @elseif (Route::has('shop.checkout'))
                        <a href="{{ route('shop.checkout') }}" class="mt-4 block rounded-md bg-indigo-600 px-4 py-2.5 text-center text-sm font-medium text-white hover:bg-indigo-500">Check out</a>
                    @endif
                    <a href="{{ route('shop.products.index') }}" class="mt-3 block text-center text-sm font-medium text-indigo-600 hover:text-indigo-500">Continue shopping</a>
                </section>
            </div>
        @endif
    </div>
</x-shop-layout>
