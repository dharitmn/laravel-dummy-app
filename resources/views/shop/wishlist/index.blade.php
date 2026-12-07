<x-shop-layout title="Your wishlist" :noindex="true">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">Your wishlist</h1>

        @if ($items === [])
            <div class="mt-6 rounded-lg border border-dashed border-gray-300 p-10 text-center">
                <p class="text-sm text-gray-600">Nothing saved yet. Use "Save to wishlist" on a product page.</p>
                <a href="{{ route('shop.products.index') }}" class="mt-4 inline-block rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Browse products</a>
            </div>
        @else
            <ul class="mt-6 divide-y divide-gray-200 border-y border-gray-200">
                @foreach ($items as $row)
                    @php($product = $row['product'])
                    <li class="flex gap-4 py-5">
                        <div class="h-24 w-24 shrink-0 overflow-hidden rounded-md bg-gray-100">
                            @if ($product['image'] ?? null)
                                <img src="{{ $product['image']['url'] }}" alt="{{ $product['image']['alt'] }}" class="h-full w-full object-cover">
                            @endif
                        </div>
                        <div class="flex flex-1 flex-wrap items-start justify-between gap-4">
                            <div>
                                @if ($row['available'])
                                    <a href="{{ route('shop.products.show', $product['slug']) }}" class="font-medium text-gray-900 hover:text-indigo-600">{{ $product['name'] }}</a>
                                @else
                                    <span class="font-medium text-gray-900">{{ $product['name'] ?? 'Product' }}</span>
                                @endif
                                @if ($row['variant'] && $row['variant']['label'] && $row['variant']['label'] !== 'Default')
                                    <p class="text-sm text-gray-500">{{ $row['variant']['label'] }}</p>
                                @endif
                                @if (! $row['available'])
                                    <p class="mt-1 text-sm font-medium text-red-600">No longer available</p>
                                @elseif ($row['variant'])
                                    <p class="mt-1 text-sm"><x-shop-price :amount="$row['variant']['price']" /></p>
                                    @unless ($row['variant']['in_stock'])<p class="text-sm text-red-600">Out of stock</p>@endunless
                                @else
                                    <p class="mt-1 text-sm">@if ($product['has_variants'])From @endif<x-shop-price :amount="$product['price_from']" :mrp="$product['mrp']" /></p>
                                    @unless ($product['in_stock'])<p class="text-sm text-red-600">Out of stock</p>@endunless
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($row['available'] && $row['variant'] && $row['variant']['in_stock'])
                                    <form method="POST" action="{{ route('shop.cart.add') }}">
                                        @csrf
                                        <input type="hidden" name="variant_id" value="{{ $row['variant']['id'] }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500">Add to cart</button>
                                    </form>
                                @elseif ($row['available'])
                                    <a href="{{ route('shop.products.show', $product['slug']) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Choose options</a>
                                @endif
                                <form method="POST" action="{{ route('shop.wishlist.destroy', $row['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2 py-2 text-sm font-medium text-red-600 hover:text-red-500">Remove</button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-shop-layout>
