<x-app-layout title="Dashboard">
    @if ($stats['commerce'] !== null)
        @php($commerce = $stats['commerce'])
        <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-5">
            <x-card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Orders today</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $commerce['orders_today'] }}</p>
            </x-card>
            <x-card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Sales today</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ \App\Modules\Shared\Support\Money::format($commerce['sales_today']) }}</p>
            </x-card>
            <a href="{{ route('orders.index', ['status' => 'confirmed']) }}" class="group">
                <x-card>
                    <p class="text-sm text-gray-500 group-hover:text-indigo-600 dark:text-gray-400">To fulfil</p>
                    <p class="mt-1 text-3xl font-semibold text-indigo-600 dark:text-indigo-400">{{ $commerce['to_fulfil'] }}</p>
                </x-card>
            </a>
            <a href="{{ route('orders.index', ['status' => 'pending_payment']) }}" class="group">
                <x-card>
                    <p class="text-sm text-gray-500 group-hover:text-indigo-600 dark:text-gray-400">Awaiting payment</p>
                    <p class="mt-1 text-3xl font-semibold text-yellow-600 dark:text-yellow-400">{{ $commerce['awaiting_payment'] }}</p>
                </x-card>
            </a>
            <x-card>
                <p class="text-sm text-gray-500 dark:text-gray-400">Failed refunds</p>
                <p class="mt-1 text-3xl font-semibold {{ $commerce['failed_refunds'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $commerce['failed_refunds'] }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">orders not yet paid back</p>
            </x-card>
        </div>
    @endif

    @can('products.view')
        <x-card class="mb-6" title="Catalog">
            <p class="text-sm text-gray-600 dark:text-gray-400">Manage products, categories, brands, attributes and HSN codes from the Catalog menu.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('catalog.products.index') }}"><x-button type="button" variant="secondary">Products</x-button></a>
                @can('create', \App\Modules\Catalog\Models\Product::class)
                    <a href="{{ route('catalog.products.create') }}"><x-button type="button">New product</x-button></a>
                @endcan
            </div>
        </x-card>
    @endcan

    @if ($stock !== null)
        <x-card class="mb-6" title="Inventory">
            <p class="text-sm text-gray-600 dark:text-gray-400">Active variants of published products.</p>
            <div class="mt-4 flex flex-wrap gap-6">
                <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="group">
                    <p class="text-3xl font-semibold text-yellow-600 dark:text-yellow-400">{{ $stock['low'] }}</p>
                    <p class="text-sm text-gray-500 group-hover:text-indigo-600 dark:text-gray-400">Low stock</p>
                </a>
                <a href="{{ route('inventory.index', ['status' => 'out']) }}" class="group">
                    <p class="text-3xl font-semibold text-red-600 dark:text-red-400">{{ $stock['out'] }}</p>
                    <p class="text-sm text-gray-500 group-hover:text-indigo-600 dark:text-gray-400">Out of stock</p>
                </a>
            </div>
        </x-card>
    @endif

    {{-- Recent activity --}}
    @can('activity.view')
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="Recent activity" class="lg:col-span-1">
            @forelse ($activity as $entry)
                <div class="py-2 {{ ! $loop->last ? 'border-b border-gray-100 dark:border-gray-700' : '' }}">
                    <p class="text-sm text-gray-700 dark:text-gray-200">
                        <span class="font-medium">{{ $entry['causer'] ?? 'System' }}</span>
                        {{ $entry['description'] }}
                        @if ($entry['subject_type'])
                            <span class="text-gray-500 dark:text-gray-400">({{ strtolower($entry['subject_type']) }})</span>
                        @endif
                    </p>
                    <p class="text-xs text-gray-400">{{ $entry['created_at']->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">No recent activity.</p>
            @endforelse
        </x-card>
    </div>
    @endcan
</x-app-layout>
