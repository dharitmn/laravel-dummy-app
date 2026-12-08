@php($money = fn ($v) => '₹'.number_format((float) $v, 2))
<x-app-shell title="Checkout" :back="route('app.cart')" tab="cart" :nav="false">
    {{-- Changing a choice asks the server for a new quote; nothing is priced in the app. --}}
    <form method="GET" action="{{ route('app.checkout') }}" class="space-y-5">
        <section>
            <div class="mb-2 flex items-baseline justify-between">
                <h2 class="font-semibold">Deliver to</h2>
                <a href="{{ route('app.addresses.create') }}" class="text-sm text-indigo-600">Add address</a>
            </div>
            @foreach ($addresses as $address)
                <label class="mb-2 flex gap-3 rounded-xl bg-white p-3 ring-1 {{ $choice['shipping_address_id'] === $address['id'] ? 'ring-indigo-600' : 'ring-gray-100' }}">
                    <input type="radio" name="shipping_address_id" value="{{ $address['id'] }}" @checked($choice['shipping_address_id'] === $address['id']) onchange="this.form.submit()" class="mt-1">
                    <span class="text-sm">
                        <span class="font-medium">{{ $address['recipient_name'] }}</span>@if ($address['label']) · {{ $address['label'] }}@endif<br>
                        {{ $address['line1'] }}@if ($address['line2']), {{ $address['line2'] }}@endif, {{ $address['city'] }}, {{ $address['state'] }} {{ $address['postal_code'] }}<br>
                        {{ $address['phone'] }}
                    </span>
                </label>
            @endforeach
        </section>

        <section>
            <h2 class="mb-2 font-semibold">Delivery</h2>
            @foreach ($methods as $method)
                <label class="mb-2 flex gap-3 rounded-xl bg-white p-3 ring-1 {{ $choice['shipping_method'] === $method['code'] ? 'ring-indigo-600' : 'ring-gray-100' }}">
                    <input type="radio" name="shipping_method" value="{{ $method['code'] }}" @checked($choice['shipping_method'] === $method['code']) onchange="this.form.submit()" class="mt-1">
                    <span class="text-sm"><span class="font-medium">{{ $method['name'] }}</span>@if ($method['delivery_estimate']) · {{ $method['delivery_estimate'] }}@endif</span>
                </label>
            @endforeach
        </section>

        <section>
            <h2 class="mb-2 font-semibold">Payment</h2>
            @foreach (['online' => 'Pay online (UPI, cards, netbanking)', 'cod' => 'Cash on delivery'] as $value => $label)
                <label class="mb-2 flex gap-3 rounded-xl bg-white p-3 ring-1 {{ $choice['payment_method'] === $value ? 'ring-indigo-600' : 'ring-gray-100' }}">
                    <input type="radio" name="payment_method" value="{{ $value }}" @checked($choice['payment_method'] === $value) onchange="this.form.submit()" class="mt-1">
                    <span class="text-sm font-medium">{{ $label }}</span>
                </label>
            @endforeach
        </section>

        <section class="flex gap-2">
            <input type="text" name="coupon_code" value="{{ $choice['coupon_code'] ?? '' }}" placeholder="Coupon code" aria-label="Coupon code" maxlength="40" class="block w-full flex-1 rounded-lg border border-gray-300 px-3 py-2.5 uppercase">
            <button class="rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold">Apply</button>
        </section>
    </form>

    @if ($problem)
        <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800">{{ $problemFields ? collect($problemFields)->flatten()->first() : $problem }}</div>
    @endif

    @if ($quote)
        <section class="mt-5 rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
            @foreach ($quote['items'] as $line)
                <div class="flex justify-between py-1"><span class="pr-3">{{ $line['quantity'] }} × {{ $line['product_name'] }}@if ($line['variant_label']) ({{ $line['variant_label'] }})@endif</span><span>{{ $money($line['line_total']) }}</span></div>
            @endforeach
            <dl class="mt-3 space-y-1 border-t border-gray-100 pt-3">
                <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ $money($quote['subtotal']) }}</dd></div>
                @if ((float) $quote['discount_total'] > 0)
                    <div class="flex justify-between text-green-700"><dt>Coupon {{ $quote['coupon']['code'] ?? '' }}</dt><dd>−{{ $money($quote['discount_total']) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt>Delivery ({{ $quote['shipping']['name'] }})</dt><dd>{{ (float) $quote['shipping_total'] > 0 ? $money($quote['shipping_total']) : 'Free' }}</dd></div>
                @if ($quote['supply_type'] === 'intra')
                    <div class="flex justify-between text-gray-600"><dt>CGST</dt><dd>{{ $money($quote['cgst_total']) }}</dd></div>
                    <div class="flex justify-between text-gray-600"><dt>SGST</dt><dd>{{ $money($quote['sgst_total']) }}</dd></div>
                @else
                    <div class="flex justify-between text-gray-600"><dt>IGST</dt><dd>{{ $money($quote['igst_total']) }}</dd></div>
                @endif
                @if ($quote['prices_include_gst'])<p class="text-xs text-gray-500">Item prices include GST.</p>@endif
                <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $money($quote['grand_total']) }}</dd></div>
            </dl>
        </section>

        <form method="POST" action="{{ route('app.checkout.place') }}" class="mt-4" x-data="{ busy: false }" @submit="busy = true">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @foreach ($choice as $field => $value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
            <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white disabled:opacity-50" :disabled="busy">
                {{ $choice['payment_method'] === 'cod' ? 'Place order' : 'Place order and pay '.$money($quote['grand_total']) }}
            </button>
        </form>
    @endif
</x-app-shell>
