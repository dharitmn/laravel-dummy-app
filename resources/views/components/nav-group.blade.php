@props(['title'])

{{-- A titled sidebar section. Rendered only when the user can see at least one of its links. --}}
@if (trim($slot) !== '')
    <div class="pt-4">
        <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">{{ $title }}</p>
        <div class="space-y-1">{{ $slot }}</div>
    </div>
@endif
