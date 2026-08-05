<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-1 flex-wrap gap-3">
            <div class="w-full max-w-xs">
                <x-input type="search" wire:model.live.debounce.300ms="search" placeholder="Search projects…" />
            </div>
            <x-select wire:model.live="status" class="max-w-40">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select>
            <x-select wire:model.live="priority" class="max-w-36">
                <option value="">All priorities</option>
                @foreach ($priorities as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        @can('projects.create')
            <a href="{{ route('projects.create') }}">
                <x-button type="button">New project</x-button>
            </a>
        @endcan
    </div>

    @if ($projects->count() === 0)
        <x-empty-state title="No projects found" description="Try adjusting the search or filters, or create a new project." />
    @else
        <div class="overflow-x-auto rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">Project</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Due</th>
                        <th class="px-4 py-3">Assignee</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($projects as $project)
                        <tr wire:key="project-{{ $project->id }}" class="text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('projects.show', $project) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $project->name }}</a>
                            </td>
                            <td class="px-4 py-3">{{ $project->customer?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="match ($project->status->value) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">
                                    {{ $project->status->label() }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3">
                                <x-badge :color="match ($project->priority->value) { 'high' => 'red', 'medium' => 'yellow', default => 'gray' }">
                                    {{ $project->priority->label() }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 {{ $project->isOverdue() ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">
                                {{ $project->due_date?->format('M j, Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3">{{ $project->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $project)
                                        <a href="{{ route('projects.edit', $project) }}" class="text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Edit</a>
                                    @endcan
                                    @can('delete', $project)
                                        <button
                                            type="button"
                                            wire:click="delete({{ $project->id }})"
                                            wire:confirm="Delete {{ $project->name }}?"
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
        <div class="mt-4">{{ $projects->links() }}</div>
    @endif
</div>
