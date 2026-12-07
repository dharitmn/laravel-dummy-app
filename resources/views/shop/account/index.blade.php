<x-shop-layout title="My account" :noindex="true">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">Hello, {{ $shopper->name }}</h1>
        <p class="mt-1 text-sm text-gray-600">{{ $shopper->email }}</p>
    </div>
</x-shop-layout>
