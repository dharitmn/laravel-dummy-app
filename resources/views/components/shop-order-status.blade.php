@props(['status', 'label'])

{{-- Order status pill for the storefront. --}}
@php
    $colour = match ($status) {
        'delivered' => 'bg-green-50 text-green-700 ring-green-600/20',
        'cancelled', 'payment_failed', 'returned' => 'bg-red-50 text-red-700 ring-red-600/20',
        'pending_payment' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        default => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {$colour}"]) }}>{{ $label }}</span>
