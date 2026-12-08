@php
    $url = route('shop.products.show', $product['slug']);
    $variants = $product['variants'];
    $first = collect($variants)->firstWhere('in_stock', true) ?? $variants[0];
    $prices = collect($variants)->pluck('price')->map(fn ($p) => (float) $p);
    $offer = fn (array $v) => [
        '@type' => 'Offer',
        'sku' => $v['sku'],
        'price' => $v['price'],
        'priceCurrency' => 'INR',
        'availability' => $v['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => $url,
    ];
    $structured = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product['name'],
        'description' => $product['description'] ? \Illuminate\Support\Str::limit(strip_tags($product['description']), 500) : null,
        'image' => collect($product['images'])->pluck('url')->all() ?: null,
        'sku' => count($variants) === 1 ? $variants[0]['sku'] : null,
        'brand' => $product['brand'] ? ['@type' => 'Brand', 'name' => $product['brand']['name']] : null,
        'category' => $product['category']['name'],
        'url' => $url,
        'aggregateRating' => $rating['count'] > 0 ? [
            '@type' => 'AggregateRating',
            'ratingValue' => $rating['average'],
            'reviewCount' => $rating['count'],
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null,
        'offers' => count($variants) === 1 ? $offer($variants[0]) : [
            '@type' => 'AggregateOffer',
            'priceCurrency' => 'INR',
            'lowPrice' => number_format($prices->min(), 2, '.', ''),
            'highPrice' => number_format($prices->max(), 2, '.', ''),
            'offerCount' => count($variants),
            'offers' => array_map($offer, $variants),
        ],
    ], fn ($value) => $value !== null);
@endphp

<x-shop-layout :title="$product['name']" :description="$product['description'] ?: $product['name'].' at '.config('app.name').'.'" :canonical="$url">
    <x-slot:head>
        <meta property="og:type" content="product">
        <meta property="og:url" content="{{ $url }}">
        @if ($product['image'])
            <meta property="og:image" content="{{ $product['image']['url'] }}">
        @endif
        <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"
        x-data="{ variants: @js($variants), images: @js($product['images']), selected: @js($first['id']), image: 0,
            get variant() { return this.variants.find(v => v.id === this.selected) },
            money(v) { return '₹' + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
            pick() { const i = this.images.findIndex(img => img.variant_id === this.selected); if (i >= 0) this.image = i } }">
        <nav aria-label="Breadcrumb" class="text-sm text-gray-500">
            <a href="{{ route('shop.home') }}" class="hover:text-gray-700">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('shop.categories.show', $product['category']['slug']) }}" class="hover:text-gray-700">{{ $product['category']['name'] }}</a>
            <span aria-hidden="true">/</span>
            <span class="text-gray-900">{{ $product['name'] }}</span>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2">
            <div>
                <div class="aspect-square w-full overflow-hidden rounded-xl bg-gray-100">
                    @forelse ($product['images'] as $i => $img)
                        <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" class="h-full w-full object-cover"
                            x-show="image === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    @empty
                        <div class="flex h-full w-full items-center justify-center text-sm text-gray-400">No image</div>
                    @endforelse
                </div>
                @if (count($product['images']) > 1)
                    <div class="mt-3 grid grid-cols-5 gap-2">
                        @foreach ($product['images'] as $i => $img)
                            <button type="button" x-on:click="image = {{ $i }}" class="aspect-square overflow-hidden rounded-md border-2"
                                :class="image === {{ $i }} ? 'border-indigo-600' : 'border-transparent'">
                                <img src="{{ $img['url'] }}" alt="" class="h-full w-full object-cover">
                                <span class="sr-only">Show image {{ $i + 1 }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @if ($product['brand'])
                    <p class="text-sm uppercase tracking-wide text-gray-500">{{ $product['brand']['name'] }}</p>
                @endif
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $product['name'] }}</h1>
                @if ($rating['count'] > 0)
                    <a href="#reviews" class="mt-2 inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900">
                        <span class="text-amber-500" aria-hidden="true">★</span>
                        {{ number_format($rating['average'], 1) }} · {{ $rating['count'] }} {{ \Illuminate\Support\Str::plural('review', $rating['count']) }}
                    </a>
                @endif

                {{-- Server-rendered price of the default variant; Alpine updates it when another is chosen. --}}
                @php($hasMrp = $first['mrp'] !== null && (float) $first['mrp'] > (float) $first['price'])
                <p class="mt-4 text-2xl">
                    <span class="font-semibold text-gray-900" x-text="money(variant.price)">₹{{ number_format((float) $first['price'], 2) }}</span>
                    <span class="ml-1 text-base text-gray-500 line-through" x-show="variant.mrp && Number(variant.mrp) > Number(variant.price)"
                        x-text="money(variant.mrp)" @unless ($hasMrp) style="display: none" @endunless>₹{{ number_format((float) $first['mrp'], 2) }}</span>
                </p>
                <p class="mt-1 text-sm text-gray-500">
                    {{ $product['tax']['prices_include_gst'] ? 'Inclusive of GST' : 'GST extra' }} ({{ rtrim(rtrim($product['tax']['gst_rate'], '0'), '.') }}%). HSN {{ $product['tax']['hsn_code'] }}.
                </p>

                @if (count($variants) > 1)
                    <div class="mt-6">
                        <label for="variant" class="block text-sm font-medium text-gray-700">Choose an option</label>
                        <select id="variant" x-model="selected" x-on:change="pick()" class="mt-1 block w-full max-w-sm rounded-md border border-gray-300 px-3 py-2 text-sm">
                            @foreach ($variants as $variant)
                                <option value="{{ $variant['id'] }}" @selected($variant['id'] === $first['id'])>
                                    {{ $variant['label'] }}{{ $variant['in_stock'] ? '' : ' (out of stock)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <p class="mt-4 text-sm font-medium" :class="variant.in_stock ? 'text-green-700' : 'text-red-600'"
                    x-text="variant.in_stock ? 'In stock' : 'Out of stock'">{{ $first['in_stock'] ? 'In stock' : 'Out of stock' }}</p>

                @if (Route::has('shop.cart.add'))
                    <form method="POST" action="{{ route('shop.cart.add') }}" class="mt-6 flex items-end gap-3">
                        @csrf
                        <input type="hidden" name="variant_id" :value="selected" value="{{ $first['id'] }}">
                        <div>
                            <label for="quantity" class="block text-sm font-medium text-gray-700">Quantity</label>
                            <input id="quantity" name="quantity" type="number" min="1" value="1" :max="Math.max(1, variant.max_quantity)"
                                class="mt-1 block w-20 rounded-md border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" :disabled="! variant.in_stock"
                            class="rounded-md bg-indigo-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                            Add to cart
                        </button>
                    </form>
                    <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                    <x-input-error :messages="$errors->get('variant_id')" class="mt-2" />
                @endif

                @if (Route::has('shop.wishlist.store'))
                    <form method="POST" action="{{ route('shop.wishlist.store') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                        <input type="hidden" name="variant_id" :value="selected" value="{{ $first['id'] }}">
                        <button type="submit" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Save to wishlist</button>
                    </form>
                @endif

                @if ($product['description'])
                    <div class="mt-8 border-t border-gray-200 pt-6">
                        <h2 class="text-sm font-medium text-gray-900">Description</h2>
                        <div class="mt-2 space-y-3 text-sm leading-6 text-gray-700">{!! nl2br(e($product['description'])) !!}</div>
                    </div>
                @endif

                @if ($product['options'] !== [])
                    <dl class="mt-6 border-t border-gray-200 pt-6 text-sm">
                        @foreach ($product['options'] as $option)
                            <div class="flex gap-2 py-1">
                                <dt class="font-medium text-gray-900">{{ $option['attribute'] }}:</dt>
                                <dd class="text-gray-700">{{ implode(', ', $option['values']) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>

        @include('shop.catalog.partials.reviews')
    </div>
</x-shop-layout>
