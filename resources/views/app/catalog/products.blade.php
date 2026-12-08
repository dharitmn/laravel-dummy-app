@php
    $title = $category ? collect($categories)->flatMap(fn ($c) => [$c, ...($c['children'] ?? [])])->firstWhere('slug', $category)['name'] ?? 'Products' : (($filters['q'] ?? null) ? 'Search' : 'Products');
    $routeName = $category ? 'app.categories.show' : 'app.products';
    $routeArgs = fn (array $extra = []) => $category
        ? array_merge(['slug' => $category], array_diff_key($filters, ['category' => 1, 'per_page' => 1, 'page' => 1]), $extra)
        : array_merge(array_diff_key($filters, ['per_page' => 1, 'page' => 1]), $extra);
@endphp
<x-app-shell :title="$title" :back="$category ? route('app.categories') : null" tab="categories" :offline="$offline">
    <form method="GET" action="{{ $category ? route('app.categories.show', $category) : route('app.products') }}" x-data="{ open: false }" class="mb-4 space-y-3">
        <div class="flex gap-2">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search" aria-label="Search" class="block w-full flex-1 rounded-full border border-gray-300 bg-white px-4 py-2.5 text-base">
            <button type="button" @click="open = ! open" class="rounded-full border border-gray-300 bg-white px-4 text-sm font-medium">Filters</button>
        </div>
        <div x-show="open" x-cloak class="space-y-3 rounded-xl bg-white p-4 ring-1 ring-gray-100">
            @unless ($category)
                <label class="block text-sm font-medium">Category
                    <select name="category" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">All</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option['slug'] }}" @selected(($filters['category'] ?? null) === $option['slug'])>{{ $option['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-medium">Min ₹<input type="number" name="min_price" min="0" step="1" value="{{ $filters['min_price'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2"></label>
                <label class="block text-sm font-medium">Max ₹<input type="number" name="max_price" min="0" step="1" value="{{ $filters['max_price'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2"></label>
            </div>
            <label class="block text-sm font-medium">Sort by
                <select name="sort" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
                    @foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false) class="rounded border-gray-300"> In stock only</label>
            <button class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white">Apply</button>
        </div>
    </form>

    @if ($problem)
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800">
            {{ $invalid ? collect($invalid)->flatten()->first() : $problem }}
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3">
        @forelse ($products as $product)
            @include('app.partials.product-card', ['product' => $product])
        @empty
            <p class="col-span-2 py-12 text-center text-gray-600">No products match.</p>
        @endforelse
    </div>

    @if (($meta['last_page'] ?? 1) > 1)
        <div class="mt-6 flex items-center justify-between text-sm">
            @if ($meta['current_page'] > 1)
                <a href="{{ route($routeName, $routeArgs(['page' => $meta['current_page'] - 1])) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2">Previous</a>
            @else <span></span> @endif
            <span class="text-gray-600">Page {{ $meta['current_page'] }} of {{ $meta['last_page'] }}</span>
            @if ($meta['current_page'] < $meta['last_page'])
                <a href="{{ route($routeName, $routeArgs(['page' => $meta['current_page'] + 1])) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2">Next</a>
            @else <span></span> @endif
        </div>
    @endif
</x-app-shell>
