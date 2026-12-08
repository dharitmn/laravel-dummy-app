<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="w-full max-w-xs">
            <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search brands…" />
        </div>
        @can('create', \App\Modules\Catalog\Models\Brand::class)
            <a href="{{ route('catalog.brands.create') }}"><x-button type="button">New brand</x-button></a>
        @endcan
    </div>

    @if ($brands->count() === 0)
        <x-empty-state title="No brands found" description="Brands are optional. Add them if you want customers to filter by brand." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Products</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($brands as $brand)
                        <tr wire:key="brand-{{ $brand->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">
                                <div class="flex items-center gap-3">
                                    @if ($brand->logoUrl())
                                        <img src="{{ $brand->logoUrl() }}" alt="" class="h-8 w-8 rounded bg-white object-contain ring-1 ring-gray-200">
                                    @endif
                                    {{ $brand->name }}
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $brand->slug }}</td>
                            <td class="px-4 py-3"><x-badge :color="$brand->is_active ? 'green' : 'gray'">{{ $brand->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                            <td class="px-4 py-3 text-right">{{ $brand->products_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $brand)
                                        <a href="{{ route('catalog.brands.edit', $brand) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $brand)
                                        <form method="POST" action="{{ route('catalog.brands.destroy', $brand) }}" onsubmit="return confirm(@js('Delete '.$brand->name.'?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-500 dark:text-red-400">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $brands->links() }}</div>
    @endif
</div>
