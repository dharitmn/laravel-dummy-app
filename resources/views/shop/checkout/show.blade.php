@php
    $rupees = fn ($amount) => '₹'.number_format((float) $amount, 2);
    $params = fn (array $changes = []) => array_filter(array_merge([
        'address' => $address?->uuid,
        'billing' => $billing?->uuid,
        'shipping' => $method['method']->code ?? null,
        'coupon' => $coupon,
    ], $changes), fn ($v) => filled($v));
    $addressLine = fn ($a) => collect([$a->line1, $a->line2, $a->landmark, $a->city, ($states[$a->state_code] ?? $a->state_code).' '.$a->postal_code])->filter()->implode(', ');
    $openAddressForm = $addresses->isEmpty() || $errors->hasAny(['recipient_name', 'phone', 'line1', 'line2', 'landmark', 'city', 'state_code', 'postal_code', 'gstin', 'label']);
@endphp

<x-shop-layout title="Checkout" :noindex="true">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold tracking-tight">Checkout</h1>

        @if ($errors->has('idempotency_key') || $errors->has('shipping_address_id') || $errors->has('shipping_method') || $errors->has('payment_method'))
            <div class="mt-4 rounded-md bg-red-50 p-4 text-sm text-red-700" role="alert">
                {{ $errors->first('idempotency_key') ?: $errors->first('shipping_address_id') ?: $errors->first('shipping_method') ?: $errors->first('payment_method') }}
            </div>
        @endif

        <div class="mt-6 grid gap-8 lg:grid-cols-5">
            <div class="space-y-8 lg:col-span-3">
                {{-- 1. Delivery address --}}
                <section aria-labelledby="address-heading">
                    <h2 id="address-heading" class="text-lg font-medium">1. Delivery address</h2>

                    @if ($addresses->isNotEmpty())
                        <form method="GET" action="{{ route('shop.checkout') }}" class="mt-3 space-y-2">
                            @foreach ($params() as $name => $value)
                                @if ($name !== 'address')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                            @endforeach
                            @foreach ($addresses as $option)
                                <label class="flex cursor-pointer gap-3 rounded-lg border p-3 text-sm {{ $address?->is($option) ? 'border-indigo-600 ring-1 ring-indigo-600' : 'border-gray-200' }}">
                                    <input type="radio" name="address" value="{{ $option->uuid }}" @checked($address?->is($option)) onchange="this.form.submit()" class="mt-1 text-indigo-600">
                                    <span>
                                        <span class="font-medium">{{ $option->recipient_name }}</span>
                                        @if ($option->label)<span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-600">{{ $option->label }}</span>@endif
                                        <span class="block text-gray-600">{{ $addressLine($option) }}</span>
                                        <span class="block text-gray-500">Phone {{ $option->phone }}</span>
                                    </span>
                                </label>
                            @endforeach

                            @if ($addresses->count() > 1)
                                <div class="pt-2">
                                    <label for="billing" class="block text-sm font-medium text-gray-700">Billing address</label>
                                    <select id="billing" name="billing" onchange="this.form.submit()" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                                        <option value="">Same as delivery address</option>
                                        @foreach ($addresses as $option)
                                            <option value="{{ $option->uuid }}" @selected($billing?->is($option))>{{ $option->recipient_name }}, {{ $option->city }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <noscript><button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm">Use this address</button></noscript>
                        </form>
                    @endif

                    <details class="mt-3 rounded-lg border border-gray-200 p-4" @if ($openAddressForm) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-indigo-600">Add a new address</summary>
                        <form method="POST" action="{{ route('shop.checkout.addresses.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                            @csrf
                            @include('shop.partials.address-fields', ['states' => $states])
                            <div class="sm:col-span-2">
                                <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Save address</button>
                            </div>
                        </form>
                    </details>
                </section>

                {{-- 2. Shipping and coupon --}}
                @if ($address)
                    <section aria-labelledby="shipping-heading">
                        <h2 id="shipping-heading" class="text-lg font-medium">2. Delivery method</h2>
                        @if ($options->isEmpty())
                            <p class="mt-3 rounded-md bg-amber-50 p-3 text-sm text-amber-800">We cannot deliver this order to the selected address. Choose another address.</p>
                        @else
                            <form method="GET" action="{{ route('shop.checkout') }}" class="mt-3 space-y-2">
                                @foreach ($params() as $name => $value)
                                    @if ($name !== 'shipping')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                                @endforeach
                                @foreach ($options as $option)
                                    <label class="flex cursor-pointer items-start justify-between gap-3 rounded-lg border p-3 text-sm {{ ($method['method']->code ?? null) === $option['method']->code ? 'border-indigo-600 ring-1 ring-indigo-600' : 'border-gray-200' }}">
                                        <span class="flex gap-3">
                                            <input type="radio" name="shipping" value="{{ $option['method']->code }}" @checked(($method['method']->code ?? null) === $option['method']->code) onchange="this.form.submit()" class="mt-1 text-indigo-600">
                                            <span>
                                                <span class="font-medium">{{ $option['method']->name }}</span>
                                                @if ($option['method']->delivery_estimate)<span class="block text-gray-500">{{ $option['method']->delivery_estimate }}</span>@endif
                                            </span>
                                        </span>
                                        <span class="font-medium">{{ $option['charge'] === 0 ? 'Free' : $rupees($option['charge'] / 100) }}</span>
                                    </label>
                                @endforeach
                                <noscript><button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm">Use this method</button></noscript>
                            </form>

                            <form method="GET" action="{{ route('shop.checkout') }}" class="mt-6">
                                @foreach ($params() as $name => $value)
                                    @if ($name !== 'coupon')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
                                @endforeach
                                <label for="coupon" class="block text-sm font-medium text-gray-700">Coupon code</label>
                                <div class="mt-1 flex gap-2">
                                    <input id="coupon" name="coupon" type="text" maxlength="40" value="{{ $couponInput }}" autocomplete="off" class="block w-48 rounded-md border border-gray-300 px-3 py-2 text-sm uppercase">
                                    <button type="submit" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Apply</button>
                                    @if ($coupon)
                                        <a href="{{ route('shop.checkout', $params(['coupon' => null])) }}" class="px-2 py-2 text-sm text-gray-600 hover:text-gray-900">Remove</a>
                                    @endif
                                </div>
                                @if ($couponError)
                                    <p class="mt-1 text-sm text-red-600" role="alert">{{ $couponError }}</p>
                                @elseif ($coupon && $quote)
                                    <p class="mt-1 text-sm text-green-700">Coupon {{ $quote['coupon']['code'] ?? $coupon }} applied.</p>
                                @endif
                            </form>
                        @endif
                    </section>
                @endif

                @if ($quoteError)
                    <p class="rounded-md bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $quoteError }}</p>
                @endif
            </div>

            {{-- Summary and payment --}}
            <aside class="h-fit rounded-lg bg-gray-50 p-6 lg:col-span-2" aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="text-lg font-medium">Order summary</h2>

                @if ($quote)
                    <ul class="mt-4 divide-y divide-gray-200 text-sm">
                        @foreach ($quote['items'] as $item)
                            <li class="flex justify-between gap-4 py-2">
                                <span>
                                    {{ $item['product_name'] }}
                                    @if ($item['variant_label'] !== 'Default')<span class="text-gray-500">({{ $item['variant_label'] }})</span>@endif
                                    <span class="text-gray-500">× {{ $item['quantity'] }}</span>
                                </span>
                                <span>{{ $rupees($item['subtotal']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-4 space-y-1 border-t border-gray-200 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-600">Subtotal</dt><dd>{{ $rupees($quote['subtotal']) }}</dd></div>
                        @if ((float) $quote['discount_total'] > 0)
                            <div class="flex justify-between text-green-700"><dt>Discount ({{ $quote['coupon']['code'] }})</dt><dd>−{{ $rupees($quote['discount_total']) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-gray-600">Delivery ({{ $quote['shipping']['name'] }})</dt><dd>{{ (float) $quote['shipping_total'] > 0 ? $rupees($quote['shipping_total']) : 'Free' }}</dd></div>
                        @if ($quote['supply_type'] === 'intra')
                            <div class="flex justify-between text-gray-600"><dt>CGST</dt><dd>{{ $rupees($quote['cgst_total']) }}</dd></div>
                            <div class="flex justify-between text-gray-600"><dt>SGST</dt><dd>{{ $rupees($quote['sgst_total']) }}</dd></div>
                        @else
                            <div class="flex justify-between text-gray-600"><dt>IGST</dt><dd>{{ $rupees($quote['igst_total']) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $rupees($quote['grand_total']) }}</dd></div>
                    </dl>
                    <p class="mt-1 text-xs text-gray-500">{{ $quote['prices_include_gst'] ? 'Prices include GST; the tax lines show the GST in them.' : 'GST is added to the prices shown.' }}</p>

                    <form method="POST" action="{{ route('shop.checkout.store') }}" class="mt-6 space-y-3">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                        <input type="hidden" name="shipping_address_id" value="{{ $address->uuid }}">
                        @if ($billing)<input type="hidden" name="billing_address_id" value="{{ $billing->uuid }}">@endif
                        <input type="hidden" name="shipping_method" value="{{ $method['method']->code }}">
                        @if ($coupon)<input type="hidden" name="coupon_code" value="{{ $coupon }}">@endif

                        <fieldset>
                            <legend class="text-sm font-medium text-gray-700">3. Payment</legend>
                            <label class="mt-2 flex items-center gap-2 text-sm">
                                <input type="radio" name="payment_method" value="online" @checked($payment->value === 'online') class="text-indigo-600">
                                Pay online (UPI, cards, net banking)
                            </label>
                            <label class="mt-2 flex items-center gap-2 text-sm {{ $codAvailable ? '' : 'text-gray-400' }}">
                                <input type="radio" name="payment_method" value="cod" @checked($payment->value === 'cod') @disabled(! $codAvailable) class="text-indigo-600">
                                Cash on delivery @unless ($codAvailable)<span class="text-xs">(not available for this order)</span>@endunless
                            </label>
                        </fieldset>

                        <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-500">
                            Place order · {{ $rupees($quote['grand_total']) }}
                        </button>
                    </form>
                @else
                    <p class="mt-4 text-sm text-gray-600">Add a delivery address to see your total.</p>
                @endif

                <a href="{{ route('shop.cart') }}" class="mt-4 block text-center text-sm font-medium text-indigo-600 hover:text-indigo-500">Back to cart</a>
            </aside>
        </div>
    </div>
</x-shop-layout>
