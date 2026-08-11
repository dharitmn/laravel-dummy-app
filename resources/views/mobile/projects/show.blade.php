<x-mobile-layout :title="$project['name']">
    <a href="{{ route('mobile.projects') }}" class="mb-3 inline-block text-sm text-indigo-600 dark:text-indigo-400">&larr; All projects</a>

    <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Status</dt>
                <dd><x-badge :color="match ($project['status']) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">{{ $project['status_label'] }}</x-badge></dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Priority</dt>
                <dd><x-badge :color="match ($project['priority']) { 'high' => 'red', 'medium' => 'yellow', default => 'gray' }">{{ $project['priority_label'] }}</x-badge></dd></div>
            @if ($project['customer'] ?? null)
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Customer</dt>
                    <dd><a href="{{ route('mobile.customers.show', $project['customer']['uuid']) }}" class="text-indigo-600 dark:text-indigo-400">{{ $project['customer']['name'] }}</a></dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Assignee</dt><dd class="text-gray-900 dark:text-gray-100">{{ $project['assignee']['name'] ?? 'Unassigned' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Start</dt><dd class="text-gray-900 dark:text-gray-100">{{ ($project['start_date'] ?? null) ? \Illuminate\Support\Carbon::parse($project['start_date'])->format('M j, Y') : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Due</dt>
                <dd class="{{ ($project['is_overdue'] ?? false) ? 'font-semibold text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">{{ ($project['due_date'] ?? null) ? \Illuminate\Support\Carbon::parse($project['due_date'])->format('M j, Y') : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Budget</dt><dd class="text-gray-900 dark:text-gray-100">{{ ($project['budget'] ?? null) !== null ? number_format((float) $project['budget'], 2) : '—' }}</dd></div>
        </dl>
    </div>

    @if ($project['description'] ?? null)
        <h2 class="mb-2 mt-6 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Description</h2>
        <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ $project['description'] }}</p>
        </div>
    @endif
</x-mobile-layout>
