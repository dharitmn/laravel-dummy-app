<x-app-layout :title="$customer->name">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card title="Details" class="lg:col-span-1">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Status</dt>
                    <dd><x-badge :color="match ($customer->status->value) { 'active' => 'green', 'lead' => 'blue', default => 'gray' }">{{ $customer->status->label() }}</x-badge></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Company</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer->company ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Email</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer->email ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Phone</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer->phone ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Location</dt><dd class="text-gray-900 dark:text-gray-100">{{ collect([$customer->city, $customer->country])->filter()->implode(', ') ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Created by</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer->creator?->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Created</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer->created_at->format('M j, Y') }}</dd></div>
            </dl>

            @if ($customer->notes)
                <p class="mt-4 border-t border-gray-100 dark:border-gray-700 pt-4 text-sm text-gray-600 dark:text-gray-300">{{ $customer->notes }}</p>
            @endif

            <div class="mt-6 flex gap-3">
                @can('update', $customer)
                    <a href="{{ route('customers.edit', $customer) }}"><x-button type="button" variant="secondary">Edit</x-button></a>
                @endcan
                @can('delete', $customer)
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer? Their projects will also be removed.')">
                        @csrf
                        @method('DELETE')
                        <x-button variant="danger">Delete</x-button>
                    </form>
                @endcan
            </div>
        </x-card>

        <x-card title="Projects" class="lg:col-span-2">
            @forelse ($customer->projects as $project)
                <div class="flex items-center justify-between py-3 {{ ! $loop->last ? 'border-b border-gray-100 dark:border-gray-700' : '' }}">
                    <div>
                        <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400">{{ $project->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Due {{ $project->due_date?->format('M j, Y') ?? '—' }}</p>
                    </div>
                    <x-badge :color="match ($project->status->value) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">
                        {{ $project->status->label() }}
                    </x-badge>
                </div>
            @empty
                <x-empty-state title="No projects yet" description="Create a project for this customer to get started.">
                    @can('projects.create')
                        <a href="{{ route('projects.create') }}"><x-button type="button">New project</x-button></a>
                    @endcan
                </x-empty-state>
            @endforelse
        </x-card>
    </div>
</x-app-layout>
