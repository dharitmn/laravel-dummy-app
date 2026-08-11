@php($can = fn (string $p) => \App\Modules\Mobile\Support\ApiClient::can($p))

<x-mobile-layout title="Customers">
    <div class="mb-4 flex items-center gap-2">
        <form method="GET" class="flex-1">
            <x-input type="search" name="q" :value="request('q')" placeholder="Search customers…" />
        </form>
        @if ($can('customers.create'))
            <a href="{{ route('mobile.customers.create') }}">
                <x-button type="button" class="whitespace-nowrap">+ New</x-button>
            </a>
        @endif
    </div>

    @if (count($customers) === 0)
        <x-empty-state title="No customers found" />
    @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @foreach ($customers as $customer)
                <a href="{{ route('mobile.customers.show', $customer['uuid']) }}" class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $customer['name'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $customer['company'] ?? $customer['email'] ?? '—' }}</p>
                    </div>
                    <x-badge :color="match ($customer['status']) { 'active' => 'green', 'lead' => 'blue', default => 'gray' }">
                        {{ $customer['status_label'] }}
                    </x-badge>
                </a>
            @endforeach
        </div>

        @if (($meta['last_page'] ?? 1) > 1)
            <div class="mt-4 flex items-center justify-between text-sm">
                @if (($meta['current_page'] ?? 1) > 1)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}" class="font-medium text-indigo-600 dark:text-indigo-400">&larr; Previous</a>
                @else
                    <span></span>
                @endif
                <span class="text-gray-500 dark:text-gray-400">Page {{ $meta['current_page'] }} of {{ $meta['last_page'] }}</span>
                @if (($meta['current_page'] ?? 1) < ($meta['last_page'] ?? 1))
                    <a href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}" class="font-medium text-indigo-600 dark:text-indigo-400">Next &rarr;</a>
                @else
                    <span></span>
                @endif
            </div>
        @endif
    @endif
</x-mobile-layout>
