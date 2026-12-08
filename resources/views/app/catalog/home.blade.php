<x-app-shell :title="config('app.name')" tab="home" :offline="$offline">
    <form action="{{ route('app.products') }}" method="GET" class="mb-4">
        <input type="search" name="q" placeholder="Search products" aria-label="Search products" minlength="2"
               class="block w-full rounded-full border border-gray-300 bg-white px-4 py-2.5 text-base">
    </form>

    @if ($home['banners'] ?? [])
        <div class="-mx-4 mb-5 flex snap-x gap-3 overflow-x-auto px-4">
            @foreach ($home['banners'] as $banner)
                @php($link = $banner['link_url'] ? (str_starts_with($banner['link_url'], '/') ? url('/app'.$banner['link_url']) : $banner['link_url']) : null)
                <a @if ($link) href="{{ $link }}" @endif class="relative w-4/5 shrink-0 snap-start overflow-hidden rounded-xl bg-gray-200">
                    <img src="{{ $banner['image_url'] }}" alt="{{ $banner['title'] }}" class="aspect-[2/1] w-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 p-3 text-white">
                        <p class="font-semibold">{{ $banner['title'] }}</p>
                        @if ($banner['subtitle'])<p class="text-xs">{{ $banner['subtitle'] }}</p>@endif
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    @if ($home['categories'] ?? [])
        <h2 class="mb-2 font-semibold">Categories</h2>
        <div class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4">
            @foreach ($home['categories'] as $category)
                <a href="{{ route('app.categories.show', $category['slug']) }}" class="shrink-0 rounded-full border border-gray-300 bg-white px-4 py-2 text-sm">{{ $category['name'] }}</a>
            @endforeach
        </div>
    @endif

    @foreach (['featured' => 'Featured', 'new_arrivals' => 'New arrivals'] as $key => $heading)
        @if ($home[$key] ?? [])
            <div class="mb-2 flex items-baseline justify-between">
                <h2 class="font-semibold">{{ $heading }}</h2>
                <a href="{{ route('app.products', $key === 'featured' ? ['featured' => 1] : []) }}" class="text-sm text-indigo-600">See all</a>
            </div>
            <div class="mb-6 grid grid-cols-2 gap-3">
                @foreach (array_slice($home[$key], 0, 6) as $product)
                    @include('app.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @endif
    @endforeach

    @if (! ($home['featured'] ?? []) && ! ($home['new_arrivals'] ?? []))
        <p class="py-12 text-center text-gray-600">No products yet. Please check back soon.</p>
    @endif
</x-app-shell>
