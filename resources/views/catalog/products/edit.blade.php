@php($money = \App\Modules\Shared\Support\Money::class)
<x-app-layout :title="$product->name">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-badge :color="$product->status->color()">{{ $product->status->label() }}</x-badge>
        @if ($product->published_at)
            <span class="text-sm text-gray-500 dark:text-gray-400">First published {{ $product->published_at->format('M j, Y') }}</span>
        @endif
        <a href="{{ route('catalog.products.index') }}" class="ml-auto text-sm text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">← All products</a>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Details --}}
        <x-card title="Details" class="xl:col-span-2">
            @can('update', $product)
                <form method="POST" action="{{ route('catalog.products.update', $product) }}">
                    @csrf
                    @method('PUT')
                    @include('catalog.products._details-fields')
                    <div class="mt-6 flex justify-end">
                        <x-button>Save details</x-button>
                    </div>
                </form>
            @else
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-500">Category</dt><dd>{{ $product->category?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">HSN code</dt><dd>{{ $product->hsnCode?->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">Brand</dt><dd>{{ $product->brand?->name ?? '—' }}</dd></div>
                </dl>
                @if ($product->description)
                    <p class="mt-4 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $product->description }}</p>
                @endif
            @endcan
        </x-card>

        {{-- Publishing --}}
        <div class="space-y-6">
            <x-card title="Publishing">
                @if ($product->isPublished())
                    <p class="text-sm text-gray-600 dark:text-gray-400">Customers can see and buy this product.</p>
                @else
                    <p class="text-sm text-gray-600 dark:text-gray-400">Customers cannot see this product.</p>
                    @if ($publishProblems)
                        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-yellow-800 dark:text-yellow-300">
                            @foreach ($publishProblems as $problem)
                                <li>{{ ucfirst($problem) }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif

                @can('publish', $product)
                    <div class="mt-4 flex flex-wrap gap-3">
                        @unless ($product->isPublished())
                            <form method="POST" action="{{ route('catalog.products.publish', $product) }}">
                                @csrf
                                <x-button :disabled="(bool) $publishProblems">Publish</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('catalog.products.unpublish', $product) }}">
                                @csrf
                                <x-button variant="secondary">Unpublish</x-button>
                            </form>
                        @endunless
                        @if ($product->status !== \App\Modules\Catalog\Enums\ProductStatus::Archived)
                            <form method="POST" action="{{ route('catalog.products.archive', $product) }}" onsubmit="return confirm('Archive this product? It will be hidden from customers.')">
                                @csrf
                                <x-button variant="secondary">Archive</x-button>
                            </form>
                        @endif
                    </div>
                @endcan

                @can('delete', $product)
                    <form method="POST" action="{{ route('catalog.products.destroy', $product) }}" class="mt-6 border-t border-gray-100 pt-4 dark:border-gray-700" onsubmit="return confirm(@js('Delete '.$product->name.'? It disappears from the admin and the shop; past orders keep their copy.'))">
                        @csrf
                        @method('DELETE')
                        <x-button variant="danger">Delete product</x-button>
                    </form>
                @endcan
            </x-card>
        </div>

        {{-- Variants --}}
        <x-card title="Variants" class="xl:col-span-3">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            <th class="px-3 py-2">SKU</th>
                            <th class="px-3 py-2">Options</th>
                            <th class="px-3 py-2 text-right">Price</th>
                            <th class="px-3 py-2 text-right">MRP</th>
                            <th class="px-3 py-2 text-right">Weight</th>
                            @if ($stockByVariant !== null)
                                <th class="px-3 py-2 text-right">Available</th>
                            @endif
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach ($product->variants as $variant)
                            <tr class="text-gray-700 dark:text-gray-200">
                                <td class="px-3 py-2 font-mono">{{ $variant->sku }}</td>
                                <td class="px-3 py-2">{{ $variant->label() }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ $money::format($variant->price) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap">{{ $money::format($variant->mrp) }}</td>
                                <td class="px-3 py-2 text-right">{{ $variant->weight_grams !== null ? $variant->weight_grams.' g' : '—' }}</td>
                                @if ($stockByVariant !== null)
                                    <td class="px-3 py-2 text-right">
                                        <a href="{{ route('inventory.variants.show', $variant) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400" title="On hand {{ $stockByVariant[$variant->id]['on_hand'] ?? 0 }}">{{ $stockByVariant[$variant->id]['available'] ?? 0 }}</a>
                                    </td>
                                @endif
                                <td class="px-3 py-2"><x-badge :color="$variant->is_active ? 'green' : 'gray'">{{ $variant->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                                <td class="px-3 py-2 text-right">
                                    @can('update', $product)
                                        <div class="flex justify-end gap-3">
                                            <a href="{{ route('catalog.products.variants.edit', [$product, $variant]) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                            @if ($product->variants->count() > 1)
                                                <form method="POST" action="{{ route('catalog.products.variants.destroy', [$product, $variant]) }}" onsubmit="return confirm(@js('Delete variant '.$variant->sku.'?'))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-500 dark:text-red-400">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @can('update', $product)
                <form method="POST" action="{{ route('catalog.products.variants.store', $product) }}" class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                    @csrf
                    <h4 class="mb-3 text-sm font-semibold text-gray-900 dark:text-gray-100">Add a variant</h4>
                    @if ($attributes->isEmpty())
                        <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">To sell options such as sizes, first create attributes and their values.</p>
                    @endif
                    @include('catalog.products._variant-fields', ['variant' => null, 'idPrefix' => 'new-variant'])
                    <input type="hidden" name="is_active" value="1">
                    <div class="mt-4 flex justify-end"><x-button>Add variant</x-button></div>
                </form>
            @endcan
        </x-card>

        {{-- Images --}}
        <x-card title="Images" class="xl:col-span-3">
            @if ($product->images->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">No images yet. The first image is the main image.</p>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($product->images as $image)
                        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                            <img src="{{ $image->url() }}" alt="{{ $image->alt }}" class="aspect-square w-full rounded object-cover">
                            @if ($loop->first)<p class="mt-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400">Main image</p>@endif
                            @can('update', $product)
                                <form method="POST" action="{{ route('catalog.products.images.update', [$product, $image]) }}" class="mt-3 space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <x-input name="alt" :value="$image->alt" placeholder="Alt text" aria-label="Alt text" />
                                    <div class="flex gap-2">
                                        <x-input name="position" type="number" min="0" :value="$image->position" class="w-20" aria-label="Position" />
                                        <x-select name="variant_id" aria-label="Variant">
                                            <option value="">All variants</option>
                                            @foreach ($product->variants as $variant)
                                                <option value="{{ $variant->id }}" @selected($image->variant_id === $variant->id)>{{ $variant->label() }}</option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                    <x-button variant="secondary" class="w-full">Save</x-button>
                                </form>
                                <form method="POST" action="{{ route('catalog.products.images.destroy', [$product, $image]) }}" class="mt-2" onsubmit="return confirm('Delete this image?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-button variant="danger" class="w-full">Delete</x-button>
                                </form>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @endif

            @can('update', $product)
                <form method="POST" action="{{ route('catalog.products.images.store', $product) }}" enctype="multipart/form-data" class="mt-6 flex flex-wrap items-end gap-4 border-t border-gray-100 pt-6 dark:border-gray-700">
                    @csrf
                    <div>
                        <x-label for="image" value="Upload an image *" />
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="mt-1 block text-sm text-gray-700 dark:text-gray-300">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JPG, PNG or WebP, up to {{ intdiv(config('catalog.image_max_kb'), 1024) }} MB.</p>
                        <x-input-error :messages="$errors->get('image')" />
                    </div>
                    <div class="min-w-48 flex-1">
                        <x-label for="image-alt" value="Alt text" />
                        <div class="mt-1"><x-input id="image-alt" name="alt" placeholder="Describe the image for screen readers" /></div>
                    </div>
                    <div>
                        <x-label for="image-variant" value="Variant" />
                        <div class="mt-1">
                            <x-select id="image-variant" name="variant_id">
                                <option value="">All variants</option>
                                @foreach ($product->variants as $variant)
                                    <option value="{{ $variant->id }}">{{ $variant->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    </div>
                    <x-button>Upload</x-button>
                </form>
            @endcan
        </x-card>
    </div>
</x-app-layout>
