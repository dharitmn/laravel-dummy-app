<x-app-layout title="Dashboard">
    {{-- CRM widgets are shown only to users who may see customers or projects; their numbers are null otherwise. --}}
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

    @if ($stats['customers_total'] !== null || $stats['projects_total'] !== null)
    {{-- Stat cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($stats['customers_total'] !== null)
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Customers</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['customers_total'] }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['customers_active'] }} active · {{ $stats['customers_leads'] }} leads</p>
        </x-card>
        @endif
        @if ($stats['projects_total'] !== null)
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Projects</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['projects_total'] }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $stats['projects_by_status']['in_progress'] ?? 0 }} in progress</p>
        </x-card>
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">Overdue projects</p>
            <p class="mt-1 text-3xl font-semibold {{ $stats['projects_overdue'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                {{ $stats['projects_overdue'] }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">past their due date</p>
        </x-card>
        <x-card>
            <p class="text-sm text-gray-500 dark:text-gray-400">My open projects</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['my_open_projects'] }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">assigned to you</p>
        </x-card>
        @endif
    </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        @if ($stats['projects_total'] !== null)
        {{-- Projects by status --}}
        <x-card title="Projects by status" class="lg:col-span-1">
            <ul class="space-y-3">
                @foreach ($stats['projects_by_status'] as $status => $count)
                    <li class="flex items-center justify-between text-sm">
                        <span class="capitalize text-gray-600 dark:text-gray-300">{{ str_replace('_', ' ', $status) }}</span>
                        <div class="flex items-center gap-3">
                            <div class="h-2 w-32 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div class="h-full rounded-full bg-indigo-500" style="width: {{ $stats['projects_total'] > 0 ? round($count / $stats['projects_total'] * 100) : 0 }}%"></div>
                            </div>
                            <span class="w-6 text-right font-medium text-gray-900 dark:text-gray-100">{{ $count }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>

        {{-- Upcoming deadlines --}}
        <x-card title="Upcoming deadlines" class="lg:col-span-1">
            @forelse ($deadlines as $project)
                <div class="flex items-center justify-between py-2 {{ ! $loop->last ? 'border-b border-gray-100 dark:border-gray-700' : '' }}">
                    <div>
                        <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400">{{ $project->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $project->customer?->name }}</p>
                    </div>
                    <span class="text-sm {{ $project->isOverdue() ? 'font-semibold text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $project->due_date->format('M j') }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming deadlines.</p>
            @endforelse
        </x-card>
        @endif

        {{-- Recent activity --}}
        @can('activity.view')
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
        @endcan
    </div>
</x-app-layout>
