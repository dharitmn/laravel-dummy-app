<x-app-layout :title="$project->name">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="Details" class="lg:col-span-1">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Status</dt>
                    <dd><x-badge :color="match ($project->status->value) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">{{ $project->status->label() }}</x-badge></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Priority</dt>
                    <dd><x-badge :color="match ($project->priority->value) { 'high' => 'red', 'medium' => 'yellow', default => 'gray' }">{{ $project->priority->label() }}</x-badge></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Customer</dt>
                    <dd><a href="{{ route('customers.show', $project->customer) }}" class="font-medium text-indigo-600 dark:text-indigo-400">{{ $project->customer->name }}</a></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Assignee</dt><dd class="text-gray-900 dark:text-gray-100">{{ $project->assignee?->name ?? 'Unassigned' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Start</dt><dd class="text-gray-900 dark:text-gray-100">{{ $project->start_date?->format('M j, Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Due</dt>
                    <dd class="{{ $project->isOverdue() ? 'font-semibold text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $project->due_date?->format('M j, Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Budget</dt><dd class="text-gray-900 dark:text-gray-100">{{ $project->budget !== null ? number_format((float) $project->budget, 2) : '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Created by</dt><dd class="text-gray-900 dark:text-gray-100">{{ $project->creator?->name ?? '—' }}</dd></div>
            </dl>

            <div class="mt-6 flex gap-3">
                @can('update', $project)
                    <a href="{{ route('projects.edit', $project) }}"><x-button type="button" variant="secondary">Edit</x-button></a>
                @endcan
                @can('delete', $project)
                    <form method="POST" action="{{ route('projects.destroy', $project) }}" onsubmit="return confirm('Delete this project?')">
                        @csrf
                        @method('DELETE')
                        <x-button variant="danger">Delete</x-button>
                    </form>
                @endcan
            </div>
        </x-card>

        <x-card title="Description" class="lg:col-span-2">
            @if ($project->description)
                <p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ $project->description }}</p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">No description provided.</p>
            @endif
        </x-card>
    </div>
</x-app-layout>
