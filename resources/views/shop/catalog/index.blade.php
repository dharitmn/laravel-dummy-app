@php
    $search = $filters['q'] ?? null;
    $heading = $category?->name ?? ($search ? 'Results for "'.$search.'"' : 'All products');
    $narrowed = filled($search) || filled($filters['brand'] ?? null) || filled($filters['min_price'] ?? null)
        || filled($filters['max_price'] ?? null) || ! empty($filters['in_stock']) || ! empty($filters['featured']);
    $action = $category ? route('shop.categories.show', $category->slug) : route('shop.products.index');
    $sorts = ['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name'];
@endphp

<x-shop-layout :title="$heading" :description="$category?->description ?: $heading.' at '.config('app.name').'.'" :canonical="$canonical" :noindex="$narrowed">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="text-sm text-gray-500">
            <a href="{{ route('shop.home') }}" class="hover:text-gray-700">Home</a>
            <span aria-hidden="true">/</span>
            @if ($category)
                <a href="{{ route('shop.products.index') }}" class="hover:text-gray-700">Products</a>
                <span aria-hidden="true">/</span>
                <span class="text-gray-900">{{ $category->name }}</span>
            @else
                <span class="text-gray-900">Products</span>
            @endif
        </nav>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ $heading }}</h1>
                @if ($category?->description)
                    <p class="mt-1 max-w-2xl text-sm text-gray-600">{{ $category->description }}</p>
                @endif
                <p class="mt-1 text-sm text-gray-500">{{ $page->total() }} {{ \Illuminate\Support\Str::plural('product', $page->total()) }}</p>
            </div>
        </div>

        @if ($subcategories !== [])
            <ul class="mt-4 flex flex-wrap gap-2" aria-label="Subcategories">
                @foreach ($subcategories as $child)
                    <li>
                        <a href="{{ route('shop.categories.show', $child['slug']) }}" class="inline-block rounded-full border border-gray-300 px-3 py-1 text-sm hover:border-indigo-600 hover:text-indigo-600">{{ $child['name'] }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="mt-6 grid gap-8 lg:grid-cols-4">
            <form method="GET" action="{{ $action }}" class="space-y-5 lg:col-span-1" aria-label="Filter products">
                @if ($search)
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                @if (! $category && filled($filters['category'] ?? null))
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                @endif

                <div>
                    <label for="sort" class="block text-sm font-medium text-gray-700">Sort by</label>
                    <select id="sort" name="sort" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($brands->isNotEmpty())
                    <div>
                        <label for="brand" class="block text-sm font-medium text-gray-700">Brand</label>
                        <select id="brand" name="brand" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                            <option value="">All brands</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->slug }}" @selected(($filters['brand'] ?? null) === $brand->slug)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <fieldset>
                    <legend class="block text-sm font-medium text-gray-700">Price (₹)</legend>
                    <div class="mt-1 flex items-center gap-2">
                        <label for="min_price" class="sr-only">Minimum price</label>
                        <input id="min_price" name="min_price" type="number" min="0" step="1" inputmode="numeric" placeholder="Min" value="{{ $filters['min_price'] ?? '' }}" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                        <span class="text-gray-400">to</span>
                        <label for="max_price" class="sr-only">Maximum price</label>
                        <input id="max_price" name="max_price" type="number" min="0" step="1" inputmode="numeric" placeholder="Max" value="{{ $filters['max_price'] ?? '' }}" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                    </div>
                </fieldset>

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock'])) class="rounded border-gray-300 text-indigo-600">
                    In stock only
                </label>

                <div class="flex gap-2">
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Apply</button>
                    @if ($narrowed || filled($filters['sort'] ?? null))
                        <a href="{{ $action }}" class="rounded-md px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Clear</a>
                    @endif
                </div>
            </form>

            <section class="lg:col-span-3" aria-label="Products">
                @if ($products === [])
                    <div class="rounded-lg border border-dashed border-gray-300 p-10 text-center">
                        <p class="text-sm text-gray-600">No products match. Try a different search or clear the filters.</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
                        @foreach ($products as $product)
                            <x-shop-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-8">
                        {{ $page->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-shop-layout>
