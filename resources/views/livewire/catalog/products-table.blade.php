@php($money = \App\Modules\Shared\Support\Money::class)
<div>
    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-1 flex-wrap gap-3">
            <div class="w-full max-w-xs">
                <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name or SKU…" />
            </div>
            <x-select wire:model.live="status" class="max-w-40">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select>
            <x-select wire:model.live="category" class="max-w-56">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ str_repeat('— ', $category->depth) }}{{ $category->name }}</option>
                @endforeach
            </x-select>
            @if ($brands->isNotEmpty())
                <x-select wire:model.live="brand" class="max-w-48">
                    <option value="">All brands</option>
                    @foreach ($brands as $brandOption)
                        <option value="{{ $brandOption->id }}">{{ $brandOption->name }}</option>
                    @endforeach
                </x-select>
            @endif
        </div>
        @can('create', \App\Modules\Catalog\Models\Product::class)
            <a href="{{ route('catalog.products.create') }}"><x-button type="button">New product</x-button></a>
        @endcan
    </div>

    @if ($products->count() === 0)
        <x-empty-state title="No products found" description="Try adjusting the search or filters, or create your first product." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3 text-right">Price</th>
                        <th class="px-4 py-3 text-right">Variants</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($products as $product)
                        <tr wire:key="product-{{ $product->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <a href="{{ route('catalog.products.edit', $product) }}" class="flex items-center gap-3 font-medium hover:text-indigo-600 dark:hover:text-indigo-400">
                                    @if ($image = $product->images->first())
                                        <img src="{{ $image->url() }}" alt="" class="h-10 w-10 rounded object-cover">
                                    @else
                                        <span class="flex h-10 w-10 items-center justify-center rounded bg-gray-100 text-xs text-gray-400 dark:bg-gray-700">—</span>
                                    @endif
                                    <span>{{ $product->name }}@if ($product->is_featured) <span class="ml-1 text-xs text-indigo-500">★</span>@endif</span>
                                </a>
                            </td>
                            <td class="px-4 py-3">{{ $product->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $product->brand?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                {{ $money::format($product->variants_min_price) }}@if ($product->variants_max_price !== null && $product->variants_max_price != $product->variants_min_price) – {{ $money::format($product->variants_max_price) }}@endif
                            </td>
                            <td class="px-4 py-3 text-right">{{ $product->variants_count }}</td>
                            <td class="px-4 py-3"><x-badge :color="$product->status->color()">{{ $product->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
</div>
