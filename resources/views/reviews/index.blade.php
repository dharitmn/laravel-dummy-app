@php
    $tz = config('shop.timezone');
    $tabs = ['pending' => 'Awaiting approval', 'approved' => 'Published', 'rejected' => 'Rejected', 'all' => 'All'];
    $current = $status?->value ?? 'all';
@endphp

<x-app-layout title="Product reviews">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
            Only customers who received a product can review it. A review is shown on the storefront and in the app after it is approved (decision D11).
        </p>
        <form method="GET" action="{{ route('reviews.index') }}" class="flex gap-2">
            <input type="hidden" name="status" value="{{ $current }}">
            <label for="q" class="sr-only">Search by product</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Search by product"
                class="block w-56 rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <x-button type="submit">Search</x-button>
        </form>
    </div>

    <nav class="mb-4 flex gap-2 text-sm" aria-label="Review status">
        @foreach ($tabs as $value => $label)
            <a href="{{ route('reviews.index', array_filter(['status' => $value, 'q' => $search])) }}" @if ($current === $value) aria-current="page" @endif
                class="rounded-md px-3 py-1.5 {{ $current === $value ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}">
                {{ $label }}@if ($value === 'pending' && $pendingCount > 0) <span class="ml-1 rounded-full bg-indigo-600 px-1.5 text-xs text-white">{{ $pendingCount }}</span>@endif
            </a>
        @endforeach
    </nav>

    @if ($reviews->isEmpty())
        <x-empty-state title="No reviews here" description="Reviews from customers who received their order appear here for approval." />
    @else
        <div class="space-y-3">
            @foreach ($reviews as $review)
                <article class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-800 dark:ring-white/10">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $review->product?->name ?? 'Deleted product' }}
                                <span class="ml-2 text-amber-500" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}<span class="text-gray-300 dark:text-gray-600">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                            </p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                {{ $review->shopper?->name }} ({{ $review->shopper?->email }}) · {{ $review->created_at->timezone($tz)->format('d M Y, H:i') }}
                                @if ($review->orderItem?->order) · Order {{ $review->orderItem->order->number }}@endif
                            </p>
                        </div>
                        @switch($review->status->value)
                            @case('approved') <x-badge color="green">Published</x-badge> @break
                            @case('rejected') <x-badge color="red">Rejected</x-badge> @break
                            @default <x-badge color="yellow">Awaiting approval</x-badge>
                        @endswitch
                    </div>

                    @if ($review->title)<p class="mt-3 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $review->title }}</p>@endif
                    @if ($review->body)<p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $review->body }}</p>@endif

                    @if ($review->moderated_at)
                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            {{ $review->status->value === 'approved' ? 'Approved' : 'Rejected' }} by {{ $review->moderator?->name ?? 'staff' }} on {{ $review->moderated_at->timezone($tz)->format('d M Y, H:i') }}@if ($review->moderation_note) · Note: {{ $review->moderation_note }}@endif
                        </p>
                    @endif

                    @can('moderate', $review)
                        <form method="POST" class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            <label for="note-{{ $review->uuid }}" class="sr-only">Internal note</label>
                            <input id="note-{{ $review->uuid }}" name="note" type="text" maxlength="255" placeholder="Internal note (optional)"
                                class="block w-64 rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            @if ($review->status->value !== 'approved')
                                <button type="submit" formaction="{{ route('reviews.approve', $review) }}" class="rounded-md bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-500">Approve</button>
                            @endif
                            @if ($review->status->value !== 'rejected')
                                <button type="submit" formaction="{{ route('reviews.reject', $review) }}" class="rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-500">Reject</button>
                            @endif
                        </form>
                    @endcan
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $reviews->links() }}</div>
    @endif
</x-app-layout>
