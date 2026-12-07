<x-app-layout title="Attributes">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            Attributes such as size or colour define product variants. Each variant takes one value per attribute.
        </p>
        @can('create', \App\Modules\Catalog\Models\Attribute::class)
            <a href="{{ route('catalog.attributes.create') }}"><x-button type="button">New attribute</x-button></a>
        @endcan
    </div>

    @if ($attributes->isEmpty())
        <x-empty-state title="No attributes yet" description="Products without options do not need attributes." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Attribute</th>
                        <th class="px-4 py-3">Values</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($attributes as $attribute)
                        <tr class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">{{ $attribute->name }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($attribute->values as $value)
                                        <x-badge>{{ $value->value }}</x-badge>
                                    @empty
                                        <span class="text-gray-400">No values yet</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $attribute)
                                        <a href="{{ route('catalog.attributes.edit', $attribute) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $attribute)
                                        <form method="POST" action="{{ route('catalog.attributes.destroy', $attribute) }}" onsubmit="return confirm(@js('Delete '.$attribute->name.' and all its values?'))">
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
