@props(['title' => null])

<div {{ $attributes->merge(['class' => 'rounded-xl bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10']) }}>
    @if ($title)
        <div class="border-b border-gray-100 dark:border-gray-700 px-4 py-3 sm:px-6">
            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h3>
        </div>
    @endif
    <div class="p-4 sm:p-6">
        {{ $slot }}
    </div>
</div>
