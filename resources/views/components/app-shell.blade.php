@props(['title' => null, 'back' => null, 'tab' => null, 'offline' => false, 'nav' => true])
{{-- Customer app layout (decision D13): the WebView page of every app screen. Top bar with an
     optional back link, an offline notice, messages, and the bottom tab bar. --}}
@php
    $signedIn = app(\App\Modules\MobileApp\Support\TokenStore::class)->signedIn();
    $tabs = [
        ['key' => 'home', 'route' => 'app.home', 'label' => 'Home', 'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
        ['key' => 'categories', 'route' => 'app.categories', 'label' => 'Shop', 'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
        ['key' => 'cart', 'route' => 'app.cart', 'label' => 'Cart', 'icon' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z'],
        ['key' => 'wishlist', 'route' => 'app.wishlist', 'label' => 'Wishlist', 'icon' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
        ['key' => 'account', 'route' => $signedIn ? 'app.account' : 'app.login', 'label' => $signedIn ? 'Account' : 'Sign in', 'icon' => 'M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-gray-50 font-sans text-gray-900 antialiased" style="padding-top: env(safe-area-inset-top);">
    <div class="flex min-h-full flex-col">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-gray-200 bg-white px-3">
            @if ($back)
                <a href="{{ $back }}" class="-ml-1 rounded-full p-2 text-gray-600" aria-label="Back">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                </a>
            @endif
            <h1 class="flex-1 truncate text-base font-semibold">{{ $title ?? config('app.name') }}</h1>
            <a href="{{ route('app.products') }}" class="rounded-full p-2 text-gray-600" aria-label="Search">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
            </a>
        </header>

        @if ($offline)
            <div class="bg-amber-100 px-4 py-2 text-xs text-amber-900" role="status">
                You are offline. Showing what was saved on this phone; prices and stock may have changed.
            </div>
        @endif

        @if (session('success') || session('error'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-cloak
                 class="mx-3 mt-3 rounded-lg px-4 py-3 text-sm {{ session('error') ? 'bg-red-50 text-red-800' : 'bg-green-50 text-green-800' }}" role="status">
                {{ session('error') ?? session('success') }}
            </div>
        @endif

        <main class="flex-1 px-4 py-4 {{ $nav ? 'pb-24' : '' }}">
            {{ $slot }}
        </main>

        @if ($nav)
            <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-gray-200 bg-white" style="padding-bottom: env(safe-area-inset-bottom);">
                @foreach ($tabs as $item)
                    <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium {{ $tab === $item['key'] ? 'text-indigo-600' : 'text-gray-500' }}">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" /></svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif
    </div>
    @stack('scripts')
    @livewireScripts
</body>
</html>
