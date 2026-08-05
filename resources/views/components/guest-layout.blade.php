@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-gray-50 dark:bg-gray-900 font-sans antialiased">
    <div class="flex min-h-full flex-col items-center justify-center px-4 py-12">
        <div class="mb-6 flex items-center gap-2">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">{{ str(config('app.name'))->substr(0, 1) }}</span>
            <span class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ config('app.name') }}</span>
        </div>
        <div class="w-full max-w-md rounded-xl bg-white dark:bg-gray-800 p-6 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 sm:p-8">
            {{ $slot }}
        </div>
    </div>
    <x-toast />
    @livewireScripts
</body>
</html>
