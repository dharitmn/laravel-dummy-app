@props(['title'])

{{-- Storefront account pages: the shop layout with the account menu. --}}
@php
    $links = [
        ['shop.account', 'Overview', request()->routeIs('shop.account')],
        ['shop.account.orders.index', 'Orders', request()->routeIs('shop.account.orders.*')],
        ['shop.account.addresses.index', 'Addresses', request()->routeIs('shop.account.addresses.*')],
        ['shop.account.profile', 'Profile and password', request()->routeIs('shop.account.profile')],
    ];
    if (Route::has('shop.wishlist')) {
        $links[] = ['shop.wishlist', 'Wishlist', false];
    }
@endphp

<x-shop-layout :title="$title" :noindex="true">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 md:grid-cols-4 lg:px-8">
        <nav aria-label="Account" class="md:col-span-1">
            <ul class="flex gap-2 overflow-x-auto text-sm md:flex-col md:gap-1">
                @foreach ($links as [$route, $label, $active])
                    <li>
                        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                            class="block whitespace-nowrap rounded-md px-3 py-2 {{ $active ? 'bg-indigo-50 font-medium text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="md:col-span-3">
            {{ $slot }}
        </div>
    </div>
</x-shop-layout>
