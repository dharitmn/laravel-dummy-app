@php
    $money = fn ($v) => '₹'.number_format((float) $v, 2);
    $when = fn ($iso) => \Illuminate\Support\Carbon::parse($iso)->timezone(config('shop.timezone'))->format('j M Y, g:i a');
    $shipping = $order['addresses']['shipping'] ?? null;
    $shipment = $order['shipment'] ?? null;
@endphp
<x-app-shell :title="'Order '.$order['number']" :back="route('app.orders')" tab="account" :offline="$offline">
    <div class="rounded-xl bg-white p-4 ring-1 ring-gray-100">
        <p class="text-lg font-semibold text-indigo-700">{{ $order['status_label'] }}</p>
        <p class="text-sm text-gray-600">Placed {{ $when($order['placed_at']) }} · {{ $order['payment_method'] === 'cod' ? 'Cash on delivery' : 'Paid online' }}</p>
        @if ($order['status'] === 'pending_payment')
            <a href="{{ route('app.checkout.pay', $order['id']) }}" class="mt-3 block rounded-lg bg-indigo-600 px-4 py-2.5 text-center font-semibold text-white">Pay now</a>
        @endif
    </div>

    @if ($shipment)
        <div class="mt-4 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
            <p class="font-semibold">Delivery tracking</p>
            <p class="mt-1">{{ $shipment['carrier'] ?: 'Courier' }}@if ($shipment['tracking_number']) · {{ $shipment['tracking_number'] }}@endif</p>
            @if ($shipment['shipped_at'])<p class="text-gray-600">Shipped {{ $when($shipment['shipped_at']) }}</p>@endif
            @if ($shipment['delivered_at'])<p class="text-gray-600">Delivered {{ $when($shipment['delivered_at']) }}</p>@endif
            @if ($shipment['tracking_url'])<a href="{{ $shipment['tracking_url'] }}" class="mt-2 inline-block font-medium text-indigo-600">Track with the courier</a>@endif
        </div>
    @endif

    <div class="mt-4 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
        <p class="font-semibold">Progress</p>
        <ol class="mt-2 space-y-2 border-l-2 border-indigo-200 pl-4">
            @foreach ($order['timeline'] ?? [] as $step)
                <li>
                    <p class="font-medium">{{ \Illuminate\Support\Str::headline($step['status']) }}</p>
                    @if ($step['note'])<p class="text-gray-600">{{ $step['note'] }}</p>@endif
                    @if ($step['at'])<p class="text-xs text-gray-500">{{ $when($step['at']) }}</p>@endif
                </li>
            @endforeach
        </ol>
    </div>

    <div class="mt-4 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
        @foreach ($order['items'] as $item)
            <div class="flex justify-between py-1"><span class="pr-3">{{ $item['quantity'] }} × {{ $item['product_name'] }}@if ($item['variant_label']) ({{ $item['variant_label'] }})@endif</span><span>{{ $money($item['line_total']) }}</span></div>
        @endforeach
        <dl class="mt-2 space-y-1 border-t border-gray-100 pt-2">
            @if ((float) $order['discount_total'] > 0)<div class="flex justify-between text-green-700"><dt>Discount</dt><dd>−{{ $money($order['discount_total']) }}</dd></div>@endif
            <div class="flex justify-between"><dt>Delivery</dt><dd>{{ $money($order['shipping_total']) }}</dd></div>
            <div class="flex justify-between text-gray-600"><dt>GST</dt><dd>{{ $money($order['tax_total']) }}</dd></div>
            <div class="flex justify-between font-semibold"><dt>Total</dt><dd>{{ $money($order['grand_total']) }}</dd></div>
            @if ((float) $order['refunded_total'] > 0)<div class="flex justify-between text-gray-600"><dt>Refunded</dt><dd>{{ $money($order['refunded_total']) }}</dd></div>@endif
        </dl>
    </div>

    @if ($shipping)
        <div class="mt-4 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
            <p class="font-semibold">Delivery address</p>
            <p class="mt-1">{{ $shipping['recipient_name'] }}, {{ $shipping['line1'] }}@if ($shipping['line2']), {{ $shipping['line2'] }}@endif, {{ $shipping['city'] }}, {{ $shipping['state_name'] }} {{ $shipping['postal_code'] }}</p>
        </div>
    @endif

    @if ($order['invoice_number'] ?? null)
        <a href="{{ route('app.orders.invoice', $order['id']) }}" class="mt-4 block rounded-lg border border-gray-300 bg-white px-4 py-3 text-center font-semibold">GST invoice {{ $order['invoice_number'] }}</a>
    @endif

    @if ($order['can_cancel'] && ! $offline)
        <form method="POST" action="{{ route('app.orders.cancel', $order['id']) }}" class="mt-4" onsubmit="return confirm('Cancel this order?')">
            @csrf
            <button class="w-full rounded-lg border border-red-300 bg-white px-4 py-3 font-semibold text-red-600">Cancel order</button>
        </form>
    @endif
</x-app-shell>
