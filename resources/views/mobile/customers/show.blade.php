<x-mobile-layout :title="$customer['name']">
    <a href="{{ route('mobile.customers') }}" class="mb-3 inline-block text-sm text-indigo-600 dark:text-indigo-400">&larr; All customers</a>

    <div class="rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Status</dt>
                <dd><x-badge :color="match ($customer['status']) { 'active' => 'green', 'lead' => 'blue', default => 'gray' }">{{ $customer['status_label'] }}</x-badge></dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Company</dt><dd class="text-gray-900 dark:text-gray-100">{{ $customer['company'] ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Email</dt>
                <dd>@if ($customer['email'])<a href="mailto:{{ $customer['email'] }}" class="text-indigo-600 dark:text-indigo-400">{{ $customer['email'] }}</a>@else — @endif</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Phone</dt>
                <dd>@if ($customer['phone'])<a href="tel:{{ $customer['phone'] }}" class="text-indigo-600 dark:text-indigo-400">{{ $customer['phone'] }}</a>@else — @endif</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500 dark:text-gray-400">Location</dt><dd class="text-gray-900 dark:text-gray-100">{{ collect([$customer['city'] ?? null, $customer['country'] ?? null])->filter()->implode(', ') ?: '—' }}</dd></div>
        </dl>
        @if ($customer['notes'] ?? null)
            <p class="mt-3 border-t border-gray-100 dark:border-gray-700 pt-3 text-sm text-gray-600 dark:text-gray-300">{{ $customer['notes'] }}</p>
        @endif
    </div>

    <h2 class="mb-2 mt-6 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Projects</h2>
    <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
        @forelse ($projects as $project)
            <a href="{{ route('mobile.projects.show', $project['uuid']) }}" class="flex items-center justify-between p-4">
                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $project['name'] }}</p>
                <x-badge :color="match ($project['status']) { 'completed' => 'green', 'in_progress' => 'blue', 'on_hold' => 'yellow', 'cancelled' => 'red', default => 'gray' }">
                    {{ $project['status_label'] }}
                </x-badge>
            </a>
        @empty
            <p class="p-4 text-sm text-gray-500 dark:text-gray-400">No projects yet.</p>
        @endforelse
    </div>
</x-mobile-layout>
