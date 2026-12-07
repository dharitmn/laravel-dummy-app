<x-shop-layout :canonical="route('shop.home')" :description="config('app.name').': shop online. Prices in INR, GST included where shown.'">
    @if ($banners->isNotEmpty())
        <section aria-label="Offers" class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
            <div class="grid gap-4 {{ $banners->count() > 1 ? 'md:grid-cols-2' : '' }}">
                @foreach ($banners as $banner)
                    @php($tag = $banner->link_url ? 'a' : 'div')
                    <{{ $tag }} @if ($banner->link_url) href="{{ $banner->link_url }}" @endif
                        class="relative block overflow-hidden rounded-xl bg-gray-100">
                        <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" class="h-48 w-full object-cover sm:h-64">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-4 text-white">
                            <p class="text-lg font-semibold">{{ $banner->title }}</p>
                            @if ($banner->subtitle)
                                <p class="text-sm">{{ $banner->subtitle }}</p>
                            @endif
                        </div>
                    </{{ $tag }}>
                @endforeach
            </div>
        </section>
    @endif

    @if ($categories !== [])
        <section aria-labelledby="categories-heading" class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <h2 id="categories-heading" class="text-xl font-semibold">Shop by category</h2>
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('shop.categories.show', $category['slug']) }}"
                            class="block rounded-lg border border-gray-200 px-4 py-3 text-sm font-medium hover:border-indigo-600 hover:text-indigo-600">
                            {{ $category['name'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($featured !== [])
        <section aria-labelledby="featured-heading" class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <h2 id="featured-heading" class="text-xl font-semibold">Featured</h2>
            <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($featured as $product)
                    <x-shop-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="new-heading" class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
        <div class="flex items-baseline justify-between">
            <h2 id="new-heading" class="text-xl font-semibold">New arrivals</h2>
            <a href="{{ route('shop.products.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">See all products</a>
        </div>
        @if ($newArrivals === [])
            <p class="mt-4 text-sm text-gray-500">Products are on their way. Please check back soon.</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($newArrivals as $product)
                    <x-shop-product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-shop-layout>
