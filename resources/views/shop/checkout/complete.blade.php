@php
    $rupees = fn ($amount) => '₹'.number_format((float) $amount, 2);
    $ship = $order['addresses']['shipping'] ?? null;
@endphp

<x-shop-layout :title="'Order '.$order['number']" :noindex="true">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($awaitingPayment)
            <h1 class="text-2xl font-semibold tracking-tight">Order {{ $order['number'] }} is waiting for payment</h1>
            <p class="mt-2 text-sm text-gray-600">We are holding your items. Pay now to confirm the order.</p>
            <a href="{{ route('shop.checkout.pay', $order['id']) }}" class="mt-4 inline-block rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Pay {{ $rupees($order['grand_total']) }}</a>
        @elseif (in_array($order['status'], ['cancelled', 'payment_failed'], true))
            <h1 class="text-2xl font-semibold tracking-tight">Order {{ $order['number'] }}: {{ $order['status_label'] }}</h1>
        @else
            <h1 class="text-2xl font-semibold tracking-tight">Thank you! Order {{ $order['number'] }} is placed.</h1>
            <p class="mt-2 text-sm text-gray-600">
                {{ $order['payment_method'] === 'cod' ? 'Pay '.$rupees($order['grand_total']).' in cash when it arrives.' : 'Your payment is received.' }}
                We'll email you when it ships.
            </p>
        @endif

        <dl class="mt-6 grid gap-4 rounded-lg border border-gray-200 p-4 text-sm sm:grid-cols-3">
            <div><dt class="text-gray-500">Status</dt><dd class="font-medium">{{ $order['status_label'] }}</dd></div>
            <div><dt class="text-gray-500">Payment</dt><dd class="font-medium">{{ $order['payment_method'] === 'cod' ? 'Cash on delivery' : 'Online' }} · {{ ucfirst(str_replace('_', ' ', $order['payment_status'])) }}</dd></div>
            <div><dt class="text-gray-500">Delivery</dt><dd class="font-medium">{{ $order['shipping_method']['name'] }}</dd></div>
        </dl>

        @if ($ship)
            <div class="mt-6 text-sm">
                <h2 class="font-medium">Delivering to</h2>
                <p class="mt-1 text-gray-600">
                    {{ $ship['recipient_name'] }}, {{ collect([$ship['line1'], $ship['line2'], $ship['landmark'], $ship['city']])->filter()->implode(', ') }},
                    {{ $ship['state_name'] }} {{ $ship['postal_code'] }} · {{ $ship['phone'] }}
                </p>
            </div>
        @endif

        <ul class="mt-6 divide-y divide-gray-200 border-y border-gray-200 text-sm">
            @foreach ($order['items'] as $item)
                <li class="flex justify-between gap-4 py-3">
                    <span>{{ $item['product_name'] }} @if ($item['variant_label'] && $item['variant_label'] !== 'Default')<span class="text-gray-500">({{ $item['variant_label'] }})</span>@endif <span class="text-gray-500">× {{ $item['quantity'] }}</span></span>
                    <span>{{ $rupees($item['line_total']) }}</span>
                </li>
            @endforeach
        </ul>

        <dl class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
            <div class="flex justify-between"><dt class="text-gray-600">Subtotal</dt><dd>{{ $rupees($order['subtotal']) }}</dd></div>
            @if ((float) $order['discount_total'] > 0)
                <div class="flex justify-between text-green-700"><dt>Discount</dt><dd>−{{ $rupees($order['discount_total']) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-gray-600">Delivery</dt><dd>{{ (float) $order['shipping_total'] > 0 ? $rupees($order['shipping_total']) : 'Free' }}</dd></div>
            <div class="flex justify-between text-gray-600"><dt>GST</dt><dd>{{ $rupees($order['tax_total']) }}</dd></div>
            <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $rupees($order['grand_total']) }}</dd></div>
        </dl>

        <div class="mt-8 flex gap-4 text-sm font-medium">
            <a href="{{ route('shop.products.index') }}" class="text-indigo-600 hover:text-indigo-500">Continue shopping</a>
            <a href="{{ route('shop.account.orders.show', $order['id']) }}" class="text-indigo-600 hover:text-indigo-500">Track this order</a>
        </div>
    </div>
</x-shop-layout>
