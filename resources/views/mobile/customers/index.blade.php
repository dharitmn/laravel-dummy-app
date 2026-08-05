<x-mobile-layout title="Customers">
    <form method="GET" class="mb-4">
        <x-input type="search" name="q" :value="request('q')" placeholder="Search customers…" />
    </form>

    @if ($customers->count() === 0)
        <x-empty-state title="No customers found" />
    @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @foreach ($customers as $customer)
                <a href="{{ route('mobile.customers.show', $customer) }}" class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $customer->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $customer->company ?? $customer->email ?? '—' }}</p>
                    </div>
                    <x-badge :color="match ($customer->status->value) { 'active' => 'green', 'lead' => 'blue', default => 'gray' }">
                        {{ $customer->status->label() }}
                    </x-badge>
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
</x-mobile-layout>
