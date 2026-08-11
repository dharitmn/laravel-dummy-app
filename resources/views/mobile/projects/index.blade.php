@php($can = fn (string $p) => \App\Modules\Mobile\Support\ApiClient::can($p))

<x-mobile-layout title="Projects">
    @if ($can('projects.create'))
        <div class="mb-3 flex justify-end">
            <a href="{{ route('mobile.projects.create') }}">
                <x-button type="button">+ New project</x-button>
            </a>
        </div>
    @endif

    <form method="GET" class="mb-4 space-y-2">
        <x-input type="search" name="q" :value="request('q')" placeholder="Search projects…" />
        <div class="flex gap-2">
            <x-select name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (\App\Modules\Project\Enums\ProjectStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
            <label class="flex shrink-0 items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <x-checkbox name="mine" value="1" :checked="request()->boolean('mine')" onchange="this.form.submit()" />
                Mine
            </label>
        </div>
    </form>

    @if (count($projects) === 0)
        <x-empty-state title="No projects found" />
    @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @foreach ($projects as $project)
                <a href="{{ route('mobile.projects.show', $project['uuid']) }}" class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $project['name'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $project['customer']['name'] ?? '' }}
                            @if ($project['due_date'] ?? null)
                                · due {{ \Illuminate\Support\Carbon::parse($project['due_date'])->format('M j') }}
                            @endif
                        </p>
                    </div>
                    <x-badge :color="match ($project['status']) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">
                        {{ $project['status_label'] }}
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
