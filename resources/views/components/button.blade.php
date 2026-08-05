@props(['variant' => 'primary', 'type' => 'submit'])

@php
    $classes = match ($variant) {
        'primary' => 'bg-indigo-600 hover:bg-indigo-500 text-white focus-visible:outline-indigo-600',
        'secondary' => 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700',
        'danger' => 'bg-red-600 hover:bg-red-500 text-white focus-visible:outline-red-600',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-md px-3 py-2 text-sm font-semibold shadow-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-50 disabled:cursor-not-allowed {$classes}"]) }}>
    {{ $slot }}
</button>
