@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'noindex' => false,
])

{{-- Customer storefront layout (decision D10). Separate from the admin layout: no admin
     links, no staff data. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name') }}</title>
    @if ($description)
        <meta name="description" content="{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($description)), 160) }}">
    @endif
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    @if ($noindex)
        <meta name="robots" content="noindex">
    @endif
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    @isset($head)
        {{ $head }}
    @endisset
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full flex-col bg-white font-sans text-gray-900 antialiased">
    <header class="border-b border-gray-200 bg-white" x-data="{ menu: false }">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">{{ str(config('app.name'))->substr(0, 1) }}</span>
                <span class="text-base font-semibold">{{ config('app.name') }}</span>
            </a>

            @if (Route::has('shop.products.index'))
                <form action="{{ route('shop.products.index') }}" method="GET" class="hidden flex-1 md:block" role="search">
                    <label for="site-search" class="sr-only">Search products</label>
                    <input id="site-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search products"
                        class="block w-full max-w-lg rounded-full border-0 bg-gray-100 px-4 py-2 text-sm text-gray-900 placeholder:text-gray-500 focus:ring-2 focus:ring-indigo-600">
                </form>
            @endif

            <nav class="ml-auto flex items-center gap-1 text-sm font-medium" aria-label="Account">
                @if (Route::has('shop.wishlist'))
                    @auth('customer')
                        <a href="{{ route('shop.wishlist') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100">Wishlist</a>
                    @endauth
                @endif
                @if (Route::has('shop.cart'))
                    <a href="{{ route('shop.cart') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100">
                        Cart @if (($cartCount ?? 0) > 0)<span class="ml-1 rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">{{ $cartCount }}</span>@endif
                    </a>
                @endif
                @auth('customer')
                    <a href="{{ route('shop.account') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100">My account</a>
                    <form method="POST" action="{{ route('shop.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100">Sign out</button>
                    </form>
                @else
                    <a href="{{ route('shop.login') }}" class="rounded-md px-3 py-2 text-gray-700 hover:bg-gray-100">Sign in</a>
                    <a href="{{ route('shop.register') }}" class="rounded-md bg-indigo-600 px-3 py-2 text-white hover:bg-indigo-500">Create account</a>
                @endauth
            </nav>
        </div>

        @if (Route::has('shop.categories.show') && ! empty($navCategories))
            <nav class="border-t border-gray-100" aria-label="Categories">
                <div class="mx-auto flex max-w-7xl gap-6 overflow-x-auto px-4 py-2 text-sm sm:px-6 lg:px-8">
                    <a href="{{ route('shop.products.index') }}" class="whitespace-nowrap font-medium text-gray-900 hover:text-indigo-600">All products</a>
                    @foreach ($navCategories as $navCategory)
                        <a href="{{ route('shop.categories.show', $navCategory['slug']) }}" class="whitespace-nowrap text-gray-600 hover:text-indigo-600">{{ $navCategory['name'] }}</a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t border-gray-200 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 py-8 text-sm text-gray-500 sm:px-6 lg:px-8">
            &copy; {{ now()->year }} {{ config('app.name') }}. Prices in INR.
        </div>
    </footer>

    <x-toast />
    @livewireScripts
    @stack('scripts')
</body>
</html>
