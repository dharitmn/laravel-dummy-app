<x-app-layout title="Notifications">
    <div class="mb-4 flex items-center justify-between">
        <div class="flex gap-2">
            <a href="{{ route('notifications.index') }}">
                <x-button type="button" :variant="request()->boolean('unread') ? 'secondary' : 'primary'">All</x-button>
            </a>
            <a href="{{ route('notifications.index', ['unread' => 1]) }}">
                <x-button type="button" :variant="request()->boolean('unread') ? 'primary' : 'secondary'">Unread</x-button>
            </a>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <x-button variant="secondary">Mark all as read</x-button>
        </form>
    </div>

    @if ($notifications->count() === 0)
        <x-empty-state title="You're all caught up" description="No notifications to show." />
    @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @foreach ($notifications as $notification)
                <div class="flex items-start justify-between gap-4 p-4 {{ $notification->read_at ? 'opacity-70' : '' }}">
                    <div class="flex items-start gap-3">
                        @unless ($notification->read_at)
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>
                        @else
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-transparent"></span>
                        @endunless
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $notification->data['title'] ?? 'Notification' }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $notification->data['message'] ?? '' }}</p>
                            <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    @unless ($notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Mark read</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $notifications->withQueryString()->links() }}</div>
    @endif
</x-app-layout>
