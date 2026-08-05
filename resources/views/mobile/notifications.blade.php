<x-mobile-layout title="Notifications">
    @if ($notifications->count() === 0)
        <x-empty-state title="You're all caught up" />
    @else
        <div class="divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @foreach ($notifications as $notification)
                <div class="flex items-start justify-between gap-3 p-4 {{ $notification->read_at ? 'opacity-70' : '' }}">
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $notification->data['title'] ?? 'Notification' }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                    @unless ($notification->read_at)
                        <form method="POST" action="{{ route('mobile.notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-xs text-indigo-600 dark:text-indigo-400">Mark read</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-mobile-layout>
