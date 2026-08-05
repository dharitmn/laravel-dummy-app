<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 gap-3">
            <div class="relative w-full max-w-xs">
                <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search customers…" />
                <div wire:loading.delay wire:target="search" class="absolute right-3 top-2.5">
                    <svg class="h-4 w-4 animate-spin text-gray-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                </div>
            </div>
            <x-select wire:model.live="status" class="max-w-40">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        @can('customers.create')
            <a href="{{ route('customers.create') }}">
                <x-button type="button">New customer</x-button>
            </a>
        @endcan
    </div>

    @if ($customers->count() === 0)
        <x-empty-state title="No customers found" description="Try adjusting the search or filters, or create your first customer." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Company</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Projects</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($customers as $customer)
                        <tr wire:key="customer-{{ $customer->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('customers.show', $customer) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $customer->name }}</a>
                            </td>
                            <td class="px-4 py-3">{{ $customer->company ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $customer->email ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="match ($customer->status->value) { 'active' => 'green', 'lead' => 'blue', default => 'gray' }">
                                    {{ $customer->status->label() }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">{{ $customer->projects_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $customer)
                                        <a href="{{ route('customers.edit', $customer) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $customer)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $customer->id }})"
                                            wire:confirm="Delete {{ $customer->name }}? Their projects will also be removed."
                                            class="text-red-600 hover:text-red-500 dark:text-red-400"
                                        >Delete</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
</div>
