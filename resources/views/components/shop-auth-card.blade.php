@props(['heading'])

<div class="mx-auto max-w-md px-4 py-12 sm:py-16">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">{{ $heading }}</h1>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700" role="status">{{ session('status') }}</div>
    @endif

    <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 sm:p-8">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="mt-6 text-center text-sm text-gray-600">{{ $footer }}</div>
    @endisset
</div>
