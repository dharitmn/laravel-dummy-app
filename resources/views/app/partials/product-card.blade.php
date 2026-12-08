{{-- A product card from the API (ProductSummaryResource). --}}
<a href="{{ route('app.products.show', $product['slug']) }}" class="block overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
    <div class="aspect-square bg-gray-100">
        @if ($product['image'])
            <img src="{{ $product['image']['url'] }}" alt="{{ $product['image']['alt'] ?? $product['name'] }}" class="h-full w-full object-cover" loading="lazy">
        @endif
    </div>
    <div class="p-2">
        <p class="line-clamp-2 text-sm font-medium">{{ $product['name'] }}</p>
        <p class="mt-1 text-sm">
            @if ($product['has_variants'])<span class="text-xs text-gray-500">From </span>@endif
            <x-shop-price :amount="$product['price_from']" />
        </p>
        @if (($product['rating']['count'] ?? 0) > 0)
            <p class="mt-0.5 text-xs text-gray-600">★ {{ $product['rating']['average'] }} ({{ $product['rating']['count'] }})</p>
        @endif
        @unless ($product['in_stock'])
            <p class="mt-0.5 text-xs font-medium text-red-600">Out of stock</p>
        @endunless
    </div>
</a>
