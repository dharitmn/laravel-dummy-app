@props(['amount', 'mrp' => null])

{{-- An INR price, with the MRP struck through when it is higher. --}}
<span {{ $attributes->merge(['class' => 'font-semibold text-gray-900']) }}>₹{{ number_format((float) $amount, 2) }}</span>
@if ($mrp !== null && (float) $mrp > (float) $amount)
    <span class="ml-1 text-sm text-gray-500 line-through"><span class="sr-only">MRP </span>₹{{ number_format((float) $mrp, 2) }}</span>
    <span class="ml-1 text-sm font-medium text-green-700">{{ (int) floor((1 - (float) $amount / (float) $mrp) * 100) }}% off</span>
@endif
