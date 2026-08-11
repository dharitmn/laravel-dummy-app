@php($can = fn (string $p) => \App\Modules\Mobile\Support\ApiClient::can($p))

<x-mobile-layout title="Home">
    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Welcome back, {{ session('mobile.user.name', 'there') }} 👋</p>

    @if ($can('customers.create') || $can('projects.create'))
        <div class="mb-4 flex gap-2">
            @if ($can('customers.create'))
                <a href="{{ route('mobile.customers.create') }}" class="flex-1">
                    <x-button type="button" class="w-full">+ Customer</x-button>
                </a>
            @endif
            @if ($can('projects.create'))
                <a href="{{ route('mobile.projects.create') }}" class="flex-1">
                    <x-button type="button" variant="secondary" class="w-full">+ Project</x-button>
                </a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('mobile.customers') }}" class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <p class="text-xs text-gray-500 dark:text-gray-400">Customers</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['customers_total'] ?? 0 }}</p>
        </a>
        <a href="{{ route('mobile.projects') }}" class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <p class="text-xs text-gray-500 dark:text-gray-400">Projects</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['projects_total'] ?? 0 }}</p>
        </a>
        <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <p class="text-xs text-gray-500 dark:text-gray-400">Overdue</p>
            <p class="mt-1 text-2xl font-semibold {{ ($stats['projects_overdue'] ?? 0) > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $stats['projects_overdue'] ?? 0 }}</p>
        </div>
        <a href="{{ route('mobile.projects', ['mine' => 1]) }}" class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <p class="text-xs text-gray-500 dark:text-gray-400">My open projects</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $stats['my_open_projects'] ?? 0 }}</p>
        </a>
    </div>

    <h2 class="mb-2 mt-6 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Upcoming deadlines</h2>
    <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        @forelse ($deadlines as $project)
            <a href="{{ route('mobile.projects.show', $project['uuid']) }}" class="flex items-center justify-between p-4">
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $project['name'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $project['customer']['name'] ?? '' }}</p>
                </div>
                <span class="text-sm {{ ($project['is_overdue'] ?? false) ? 'font-semibold text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }}">
                    {{ $project['due_date'] ? \Illuminate\Support\Carbon::parse($project['due_date'])->format('M j') : '—' }}
                </span>
            </a>
        @empty
            <p class="p-4 text-sm text-gray-500 dark:text-gray-400">No upcoming deadlines.</p>
        @endforelse
    </div>
</x-mobile-layout>
