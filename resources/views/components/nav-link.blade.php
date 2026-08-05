@props(['href', 'active' => false])

<a href="{{ $href }}" {{ $attributes->merge([
    'class' => ($active
        ? 'bg-gray-100 dark:bg-gray-700/60 text-indigo-600 dark:text-indigo-400 '
        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40 ')
        .'group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
]) }}>
    {{ $slot }}
</a>
