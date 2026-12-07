<x-app-layout title="Categories">
    <div class="mb-4 flex justify-end">
        @can('create', \App\Modules\Catalog\Models\Category::class)
            <a href="{{ route('catalog.categories.create') }}"><x-button type="button">New category</x-button></a>
        @endcan
    </div>

    @if ($categories->isEmpty())
        <x-empty-state title="No categories yet" description="Create top-level categories first, then subcategories under them." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3 text-right">Position</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Products</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($categories as $category)
                        <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium" style="padding-left: {{ 1 + $category->depth * 1.5 }}rem">
                                @if ($category->depth > 0)<span class="text-gray-400">└</span>@endif
                                {{ $category->name }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $category->slug }}</td>
                            <td class="px-4 py-3 text-right">{{ $category->position }}</td>
                            <td class="px-4 py-3"><x-badge :color="$category->is_active ? 'green' : 'gray'">{{ $category->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
                            <td class="px-4 py-3 text-right">{{ $category->products_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $category)
                                        <a href="{{ route('catalog.categories.edit', $category) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $category)
                                        <form method="POST" action="{{ route('catalog.categories.destroy', $category) }}" onsubmit="return confirm(@js('Delete '.$category->name.'?'))">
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
    @endif
</x-app-layout>
