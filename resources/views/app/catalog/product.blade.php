@php
    $variants = $product['variants'];
    $first = collect($variants)->firstWhere('in_stock', true) ?? $variants[0] ?? null;
    $signedIn = app(\App\Modules\MobileApp\Support\TokenStore::class)->signedIn();
@endphp
<x-app-shell :title="$product['name']" :back="url()->previous() !== url()->current() ? url()->previous() : route('app.home')" tab="categories" :offline="$offline">
    <div x-data="{
            variants: @js($variants),
            selected: @js($first['id'] ?? null),
            get variant() { return this.variants.find(v => v.id === this.selected) },
            money(value) { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(value) },
         }">
        <div class="-mx-4 flex snap-x overflow-x-auto">
            @forelse ($product['images'] as $image)
                <img src="{{ $image['url'] }}" alt="{{ $image['alt'] ?? $product['name'] }}" class="aspect-square w-full shrink-0 snap-center object-cover">
            @empty
                <div class="aspect-square w-full bg-gray-100"></div>
            @endforelse
        </div>

        @if ($product['brand'])<p class="mt-4 text-sm text-gray-500">{{ $product['brand']['name'] }}</p>@endif
        <h2 class="mt-1 text-xl font-semibold">{{ $product['name'] }}</h2>
        @if (($product['rating']['count'] ?? 0) > 0)
            <p class="mt-1 text-sm text-gray-600">★ {{ $product['rating']['average'] }} · {{ $product['rating']['count'] }} {{ Str::plural('review', $product['rating']['count']) }}</p>
        @endif

        <template x-if="variant">
            <div class="mt-3">
                <span class="text-2xl font-semibold" x-text="money(variant.price)"></span>
                <template x-if="variant.mrp && Number(variant.mrp) > Number(variant.price)">
                    <span class="ml-2 text-gray-500 line-through" x-text="money(variant.mrp)"></span>
                </template>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $product['tax']['prices_include_gst'] ? 'Price includes GST' : 'GST is added at checkout' }} ({{ rtrim(rtrim($product['tax']['gst_rate'], '0'), '.') }}%).
                </p>
                <p class="mt-1 text-sm font-medium" :class="variant.in_stock ? 'text-green-700' : 'text-red-600'" x-text="variant.in_stock ? 'In stock' : 'Out of stock'"></p>
            </div>
        </template>

        @if (count($variants) > 1)
            <fieldset class="mt-4">
                <legend class="text-sm font-medium">Choose an option</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($variants as $variant)
                        <button type="button" @click="selected = @js($variant['id'])"
                                class="rounded-lg border px-3 py-2 text-sm"
                                :class="selected === @js($variant['id']) ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-300 bg-white {{ $variant['in_stock'] ? '' : 'text-gray-400 line-through' }}'">
                            {{ $variant['label'] }}
                        </button>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @if ($first)
            <form method="POST" action="{{ route('app.cart.add') }}" class="mt-5 flex gap-2">
                @csrf
                <input type="hidden" name="variant_id" :value="selected">
                <label class="sr-only" for="quantity">Quantity</label>
                <select id="quantity" name="quantity" class="rounded-lg border border-gray-300 px-3 py-3">
                    @foreach (range(1, 10) as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                </select>
                <button class="flex-1 rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white disabled:opacity-50" :disabled="! variant || ! variant.in_stock">Add to cart</button>
            </form>
            @if ($signedIn)
                <form method="POST" action="{{ route('app.wishlist.store') }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                    <input type="hidden" name="variant_id" :value="selected">
                    <button class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 font-semibold">♡ Save to wishlist</button>
                </form>
            @endif
        @endif

        @if ($product['description'])
            <div class="mt-6">
                <h3 class="font-semibold">Description</h3>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $product['description'] }}</p>
            </div>
        @endif
    </div>

    <section class="mt-8" id="reviews">
        <h3 class="font-semibold">Reviews</h3>
        @forelse ($reviews as $review)
            <div class="mt-3 rounded-xl bg-white p-3 ring-1 ring-gray-100">
                <p class="text-sm"><span class="text-amber-500">{{ str_repeat('★', $review['rating']) }}</span><span class="text-gray-300">{{ str_repeat('★', 5 - $review['rating']) }}</span> <span class="font-medium">{{ $review['title'] }}</span></p>
                @if ($review['body'])<p class="mt-1 text-sm text-gray-700">{{ $review['body'] }}</p>@endif
                <p class="mt-1 text-xs text-gray-500">{{ $review['author'] }} · Verified purchase</p>
            </div>
        @empty
            <p class="mt-2 text-sm text-gray-600">No reviews yet.</p>
        @endforelse

        @if ($mine && $mine['review'])
            <p class="mt-4 rounded-lg bg-gray-100 p-3 text-sm">Your review: {{ $mine['review']['status_label'] }}.</p>
        @elseif ($mine && $mine['eligibility'] === 'can_review')
            <form method="POST" action="{{ route('app.reviews.store', $product['slug']) }}" class="mt-4 space-y-3 rounded-xl bg-white p-4 ring-1 ring-gray-100">
                @csrf
                <p class="font-medium">Write a review</p>
                <select name="rating" class="block w-full rounded-lg border border-gray-300 px-3 py-2" required>
                    @foreach ([5, 4, 3, 2, 1] as $stars)<option value="{{ $stars }}">{{ $stars }} {{ Str::plural('star', $stars) }}</option>@endforeach
                </select>
                @include('app.partials.field', ['name' => 'title', 'label' => 'Title (optional)', 'attrs' => 'maxlength="120"'])
                <textarea name="body" rows="3" maxlength="2000" placeholder="What did you think?" class="block w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('body') }}</textarea>
                <button class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white">Submit review</button>
            </form>
        @endif
    </section>
</x-app-shell>
