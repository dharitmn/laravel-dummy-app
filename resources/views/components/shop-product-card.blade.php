@props(['product'])

{{-- A product card. $product is a ProductSummaryResource array (same shape as the API). --}}
<article class="group relative flex flex-col">
    <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
        @if ($product['image'])
            <img src="{{ $product['image']['url'] }}" alt="{{ $product['image']['alt'] }}" loading="lazy"
                class="h-full w-full object-cover object-center transition group-hover:opacity-90">
        @else
            <div class="flex h-full w-full items-center justify-center text-sm text-gray-400">No image</div>
        @endif
    </div>
    <div class="mt-3 flex flex-1 flex-col">
        @if ($product['brand'])
            <p class="text-xs uppercase tracking-wide text-gray-500">{{ $product['brand']['name'] }}</p>
        @endif
        <h3 class="text-sm font-medium text-gray-900">
            <a href="{{ route('shop.products.show', $product['slug']) }}">
                <span class="absolute inset-0" aria-hidden="true"></span>
                {{ $product['name'] }}
            </a>
        </h3>
        <p class="mt-1">
            @if ($product['has_variants'])<span class="text-sm text-gray-500">From </span>@endif
            <x-shop-price :amount="$product['price_from']" :mrp="$product['mrp']" />
        </p>
        @if (($product['rating']['count'] ?? 0) > 0)
            <p class="mt-1 text-xs text-gray-600"><span class="text-amber-500" aria-hidden="true">★</span> {{ number_format($product['rating']['average'], 1) }} ({{ $product['rating']['count'] }})<span class="sr-only"> out of 5 stars</span></p>
        @endif
        @unless ($product['in_stock'])
            <p class="mt-1 text-sm font-medium text-red-600">Out of stock</p>
        @endunless
    </div>
</article>
