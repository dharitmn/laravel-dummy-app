<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="w-full max-w-xs">
            <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search code or description…" />
        </div>
        @can('create', \App\Modules\Catalog\Models\HsnCode::class)
            <a href="{{ route('catalog.hsn-codes.create') }}"><x-button type="button">New HSN code</x-button></a>
        @endcan
    </div>

    @if ($hsnCodes->count() === 0)
        <x-empty-state title="No HSN codes" description="Add the HSN codes of the goods you sell, with their GST rates. Products need one before they can be created." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3 text-right">GST rate</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Products</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($hsnCodes as $hsnCode)
                        <tr wire:key="hsn-{{ $hsnCode->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-mono font-medium">{{ $hsnCode->code }}</td>
                            <td class="px-4 py-3">{{ $hsnCode->description }}</td>
                            <td class="px-4 py-3 text-right">{{ \App\Modules\Shared\Support\Money::percent($hsnCode->gst_rate) }}</td>
                            <td class="px-4 py-3"><x-badge :color="$hsnCode->is_active ? 'green' : 'gray'">{{ $hsnCode->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
                            <td class="px-4 py-3 text-right">{{ $hsnCode->products_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    @can('update', $hsnCode)
                                        <a href="{{ route('catalog.hsn-codes.edit', $hsnCode) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $hsnCode)
                                        <form method="POST" action="{{ route('catalog.hsn-codes.destroy', $hsnCode) }}" onsubmit="return confirm(@js('Delete HSN code '.$hsnCode->code.'?'))">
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
        <div class="mt-4">{{ $hsnCodes->links() }}</div>
    @endif
</div>
