<div>
    <div class="mb-4 flex flex-wrap gap-3">
        <div class="w-full max-w-xs">
            <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Name, email or phone…" />
        </div>
        <x-select wire:model.live="status" class="max-w-40">
            <option value="">All customers</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </x-select>
    </div>

    @if ($shoppers->count() === 0)
        <x-empty-state title="No customers found" description="Customers appear here when they register in the app or on the website." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3 text-right">Orders</th>
                        <th class="px-4 py-3">Joined</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($shoppers as $shopper)
                        <tr wire:key="shopper-{{ $shopper->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3">
                                <a href="{{ route('shoppers.show', $shopper) }}" class="font-medium hover:text-indigo-600 dark:hover:text-indigo-400">{{ $shopper->name }}</a>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $shopper->email }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $shopper->phone ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $shopper->orders_count }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $shopper->created_at?->timezone(config('shop.timezone'))->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="$shopper->is_active ? 'green' : 'gray'">{{ $shopper->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $shoppers->links() }}</div>
    @endif
</div>
