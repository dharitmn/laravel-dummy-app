@php
    $rupees = fn ($amount) => '₹'.number_format((float) $amount, 2);
    $at = fn (?string $iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->timezone(config('shop.timezone'))->format('j M Y, g:i a') : '';
    $statusLabels = \App\Modules\Order\Enums\OrderStatus::options();
    $addressText = fn (array $a) => collect([$a['line1'], $a['line2'], $a['landmark'], $a['city']])->filter()->implode(', ').', '.$a['state_name'].' '.$a['postal_code'];
@endphp

<x-shop-account :title="'Order '.$order['number']">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Order {{ $order['number'] }}</h1>
            <p class="mt-1 text-sm text-gray-600">Placed {{ $at($order['placed_at']) }}</p>
        </div>
        <x-shop-order-status :status="$order['status']" :label="$order['status_label']" class="text-sm" />
    </div>

    <div class="mt-4 flex flex-wrap gap-3">
        @if ($awaitingPayment)
            <a href="{{ route('shop.checkout.pay', $order['id']) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Pay {{ $rupees($order['grand_total']) }}</a>
        @endif
        @if ($order['invoice_number'])
            <a href="{{ route('shop.account.orders.invoice', $order['id']) }}" target="_blank" rel="noopener" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Download invoice {{ $order['invoice_number'] }}</a>
        @endif
    </div>

    <dl class="mt-6 grid gap-4 rounded-lg border border-gray-200 p-4 text-sm sm:grid-cols-3">
        <div><dt class="text-gray-500">Payment</dt><dd class="font-medium">{{ $order['payment_method'] === 'cod' ? 'Cash on delivery' : 'Online' }} · {{ ucfirst(str_replace('_', ' ', $order['payment_status'])) }}</dd></div>
        <div><dt class="text-gray-500">Delivery method</dt><dd class="font-medium">{{ $order['shipping_method']['name'] }}</dd></div>
        @if ((float) $order['refunded_total'] > 0)
            <div><dt class="text-gray-500">Refunded</dt><dd class="font-medium">{{ $rupees($order['refunded_total']) }}</dd></div>
        @endif
    </dl>

    <div class="mt-6 grid gap-6 text-sm sm:grid-cols-2">
        @foreach (['shipping' => 'Delivery address', 'billing' => 'Billing address'] as $type => $heading)
            @if ($a = $order['addresses'][$type] ?? null)
                <div>
                    <h2 class="font-medium">{{ $heading }}</h2>
                    <p class="mt-1 text-gray-600">{{ $a['recipient_name'] }}<br>{{ $addressText($a) }}<br>Phone {{ $a['phone'] }}@if ($a['gstin'])<br>GSTIN {{ $a['gstin'] }}@endif</p>
                </div>
            @endif
        @endforeach
    </div>

    <ul class="mt-6 divide-y divide-gray-200 border-y border-gray-200 text-sm">
        @foreach ($order['items'] as $item)
            <li class="flex justify-between gap-4 py-3">
                <span>
                    {{ $item['product_name'] }} @if ($item['variant_label'] && $item['variant_label'] !== 'Default')<span class="text-gray-500">({{ $item['variant_label'] }})</span>@endif
                    <span class="text-gray-500">× {{ $item['quantity'] }} at {{ $rupees($item['unit_price']) }}</span>
                </span>
                <span>{{ $rupees($item['line_total']) }}</span>
            </li>
        @endforeach
    </ul>

    <dl class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
        <div class="flex justify-between"><dt class="text-gray-600">Subtotal</dt><dd>{{ $rupees($order['subtotal']) }}</dd></div>
        @if ((float) $order['discount_total'] > 0)
            <div class="flex justify-between text-green-700"><dt>Discount @if ($order['coupon_code'])({{ $order['coupon_code'] }})@endif</dt><dd>−{{ $rupees($order['discount_total']) }}</dd></div>
        @endif
        <div class="flex justify-between"><dt class="text-gray-600">Delivery</dt><dd>{{ (float) $order['shipping_total'] > 0 ? $rupees($order['shipping_total']) : 'Free' }}</dd></div>
        @if ($order['supply_type'] === 'intra')
            <div class="flex justify-between text-gray-600"><dt>CGST</dt><dd>{{ $rupees($order['cgst_total']) }}</dd></div>
            <div class="flex justify-between text-gray-600"><dt>SGST</dt><dd>{{ $rupees($order['sgst_total']) }}</dd></div>
        @else
            <div class="flex justify-between text-gray-600"><dt>IGST</dt><dd>{{ $rupees($order['igst_total']) }}</dd></div>
        @endif
        <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $rupees($order['grand_total']) }}</dd></div>
    </dl>

    <section aria-labelledby="timeline-heading" class="mt-8">
        <h2 id="timeline-heading" class="text-lg font-medium">Order timeline</h2>
        <ol class="mt-3 space-y-3 border-l border-gray-200 pl-4 text-sm">
            @foreach (array_reverse($order['timeline']) as $event)
                <li>
                    <p class="font-medium">{{ $statusLabels[$event['status']] ?? ucfirst(str_replace('_', ' ', $event['status'])) }}</p>
                    <p class="text-gray-500">{{ $at($event['at']) }}@if ($event['note']) · {{ $event['note'] }}@endif</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($order['can_cancel'])
        <section aria-labelledby="cancel-heading" class="mt-8 rounded-lg border border-red-200 p-4">
            <h2 id="cancel-heading" class="font-medium">Cancel this order</h2>
            <p class="mt-1 text-sm text-gray-600">
                You can cancel until the order is packed.
                {{ $order['payment_status'] === 'paid' ? 'Your online payment will be refunded in full.' : '' }}
            </p>
            <form method="POST" action="{{ route('shop.account.orders.cancel', $order['id']) }}" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="return confirm('Cancel order {{ $order['number'] }}?')">
                @csrf
                <div class="flex-1">
                    <label for="reason" class="block text-sm text-gray-700">Reason <span class="text-gray-400">(optional)</span></label>
                    <input id="reason" name="reason" type="text" maxlength="255" value="{{ old('reason') }}" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                    <x-input-error :messages="$errors->get('reason')" />
                </div>
                <button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-500">Cancel order</button>
            </form>
        </section>
    @endif
</x-shop-account>
