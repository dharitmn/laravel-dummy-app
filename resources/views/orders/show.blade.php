@php
    $money = \App\Modules\Shared\Support\Money::class;
    $tz = config('shop.timezone');
    $statusLabel = fn (?string $value) => $value ? (\App\Modules\Order\Enums\OrderStatus::tryFrom($value)?->label() ?? $value) : '—';
    $shipping = $order->addresses->firstWhere('type', 'shipping');
    $billing = $order->addresses->firstWhere('type', 'billing');
    $failedRefunds = $order->refunds->where('status', \App\Modules\Payment\Models\Refund::FAILED);
@endphp
<x-app-layout :title="'Order '.$order->number">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('orders.index') }}" class="text-sm text-gray-500 hover:text-indigo-600 dark:text-gray-400">← Orders</a>
            <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
            <x-badge :color="$order->payment_status->color()">Payment: {{ $order->payment_status->label() }}</x-badge>
            <span class="text-sm text-gray-500 dark:text-gray-400">
                Placed {{ $order->placed_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }} ·
                {{ $order->isCashOnDelivery() ? 'Cash on delivery' : 'Online payment' }}
            </span>
        </div>
        @if ($order->invoice)
            <a href="{{ route('orders.invoice', $order) }}" target="_blank" rel="noopener"><x-button type="button" variant="secondary">Invoice {{ $order->invoice->number }}</x-button></a>
        @endif
    </div>

    @if ($failedRefunds->isNotEmpty())
        <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-700 ring-1 ring-red-600/20 dark:bg-red-500/10 dark:text-red-400">
            {{ $failedRefunds->count() === 1 ? 'A refund' : $failedRefunds->count().' refunds' }} for this order failed at the payment gateway.
            The customer has not been paid back. Use the refund form to try again.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-card title="Items">
                <div class="-m-4 overflow-x-auto sm:-m-6">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead>
                            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3">HSN · GST</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Price</th>
                                <th class="px-4 py-3 text-right">Taxable</th>
                                <th class="px-4 py-3 text-right">GST</th>
                                <th class="px-4 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-medium">{{ $item->product_name }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $item->variant_label }} · {{ $item->sku }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $item->hsn_code ?: '—' }} · {{ $money::percent($item->gst_rate) }}</td>
                                    <td class="px-4 py-3 text-right">{{ $item->quantity }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($item->unit_price) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($item->taxable_value) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format(round((float) $item->cgst_amount + (float) $item->sgst_amount + (float) $item->igst_amount, 2)) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card title="Totals">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm text-gray-700 dark:text-gray-200 sm:max-w-md">
                    <dt>Subtotal</dt><dd class="text-right">{{ $money::format($order->subtotal) }}</dd>
                    @if ((float) $order->discount_total > 0)
                        <dt>Discount @if ($order->coupon_code)<span class="text-xs text-gray-500">({{ $order->coupon_code }})</span>@endif</dt>
                        <dd class="text-right">−{{ $money::format($order->discount_total) }}</dd>
                    @endif
                    <dt>Shipping <span class="text-xs text-gray-500">({{ $order->shipping_method_name }})</span></dt><dd class="text-right">{{ $money::format($order->shipping_total) }}</dd>
                    <dt>Taxable value</dt><dd class="text-right">{{ $money::format($order->taxable_total) }}</dd>
                    @if ($order->supply_type === \App\Modules\Checkout\Services\TaxService::INTRA)
                        <dt>CGST</dt><dd class="text-right">{{ $money::format($order->cgst_total) }}</dd>
                        <dt>SGST</dt><dd class="text-right">{{ $money::format($order->sgst_total) }}</dd>
                    @else
                        <dt>IGST</dt><dd class="text-right">{{ $money::format($order->igst_total) }}</dd>
                    @endif
                    <dt class="font-semibold">Grand total</dt><dd class="text-right font-semibold">{{ $money::format($order->grand_total) }}</dd>
                    @if ((float) $order->refunded_total > 0)
                        <dt>Refunded</dt><dd class="text-right">−{{ $money::format($order->refunded_total) }}</dd>
                    @endif
                </dl>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Prices {{ $order->prices_include_gst ? 'include' : 'exclude' }} GST ·
                    {{ $order->supply_type === \App\Modules\Checkout\Services\TaxService::INTRA ? 'Intra-state supply' : 'Inter-state supply' }} ·
                    place of supply {{ $order->place_of_supply_state_code }}
                </p>
            </x-card>

            <x-card title="Payments">
                @if ($order->payments->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">No payment recorded yet.</p>
                @else
                    <div class="-m-4 overflow-x-auto sm:-m-6">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3">Gateway</th>
                                    <th class="px-4 py-3">Reference</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Received</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                                @foreach ($order->payments as $payment)
                                    <tr>
                                        <td class="px-4 py-3">{{ $payment->gateway === 'cod' ? 'Cash on delivery' : ucfirst($payment->gateway) }}@if ($payment->method) <span class="text-xs text-gray-500">· {{ $payment->method }}</span>@endif</td>
                                        <td class="px-4 py-3 font-mono text-xs">{{ $payment->gateway_payment_id ?? $payment->gateway_order_id ?? '—' }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($payment->amount) }}</td>
                                        <td class="px-4 py-3">
                                            <x-badge :color="match ($payment->status) { 'captured' => 'green', 'failed' => 'red', 'refunded', 'partially_refunded' => 'blue', default => 'yellow' }">{{ str_replace('_', ' ', $payment->status) }}</x-badge>
                                            @if ($payment->error_description)
                                                <div class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $payment->error_description }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">{{ $payment->captured_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            @if ($order->refunds->isNotEmpty())
                <x-card title="Refunds">
                    <div class="-m-4 overflow-x-auto sm:-m-6">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-3">Requested</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3">Reason</th>
                                    <th class="px-4 py-3">By</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-200">
                                @foreach ($order->refunds->sortByDesc('id') as $refund)
                                    <tr @class(['bg-red-50/60 dark:bg-red-500/5' => $refund->status === 'failed'])>
                                        <td class="px-4 py-3 whitespace-nowrap">{{ $refund->created_at?->timezone($tz)->format('d M Y, H:i') }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ $money::format($refund->amount) }}</td>
                                        <td class="px-4 py-3">{{ $refund->reason }}</td>
                                        <td class="px-4 py-3">{{ $refund->requester?->name ?? 'System' }}</td>
                                        <td class="px-4 py-3">
                                            <x-badge :color="match ($refund->status) { 'processed' => 'green', 'failed' => 'red', default => 'yellow' }">{{ ucfirst($refund->status) }}</x-badge>
                                            @if ($refund->error)
                                                <div class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $refund->error }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endif

            <x-card title="History">
                <ol class="space-y-3 text-sm">
                    @foreach ($order->histories->sortByDesc('id') as $history)
                        <li class="flex gap-3">
                            <span class="mt-1.5 h-2 w-2 flex-none rounded-full bg-indigo-500"></span>
                            <div class="text-gray-700 dark:text-gray-200">
                                <div>
                                    <span class="font-medium">{{ $statusLabel($history->to_status) }}</span>
                                    @if ($history->from_status)<span class="text-gray-500 dark:text-gray-400">from {{ $statusLabel($history->from_status) }}</span>@endif
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $history->created_at?->timezone($tz)->format('d M Y, H:i') }} ·
                                    {{ $history->user?->name ?? ucfirst($history->actor) }}
                                    @if ($history->note) · {{ $history->note }}@endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

        <div class="space-y-6">
            @if ($transitions !== [] && auth()->user()->can('update', $order))
                <x-card title="Update status">
                    <form method="POST" action="{{ route('orders.status', $order) }}" class="space-y-4">
                        @csrf
                        <div>
                            <x-label for="status" value="Move to" />
                            <div class="mt-1">
                                <x-select id="status" name="status">
                                    @foreach ($transitions as $next)
                                        <option value="{{ $next->value }}" @selected(old('status') === $next->value)>{{ $next->label() }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                            <x-input-error :messages="$errors->get('status')" />
                        </div>
                        @if (in_array(\App\Modules\Order\Enums\OrderStatus::Shipped, $transitions, true))
                            <div class="space-y-3 rounded-lg bg-gray-50 p-3 dark:bg-gray-900/40">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Tracking details are saved when the order moves to Shipped.</p>
                                <div>
                                    <x-label for="carrier" value="Carrier" />
                                    <div class="mt-1"><x-input id="carrier" name="carrier" :value="old('carrier')" /></div>
                                    <x-input-error :messages="$errors->get('carrier')" />
                                </div>
                                <div>
                                    <x-label for="tracking_number" value="Tracking number" />
                                    <div class="mt-1"><x-input id="tracking_number" name="tracking_number" :value="old('tracking_number')" /></div>
                                    <x-input-error :messages="$errors->get('tracking_number')" />
                                </div>
                                <div>
                                    <x-label for="tracking_url" value="Tracking link (https)" />
                                    <div class="mt-1"><x-input id="tracking_url" name="tracking_url" type="url" :value="old('tracking_url')" /></div>
                                    <x-input-error :messages="$errors->get('tracking_url')" />
                                </div>
                            </div>
                        @endif
                        <div>
                            <x-label for="note" value="Note" />
                            <div class="mt-1"><x-input id="note" name="note" :value="old('note')" /></div>
                            <x-input-error :messages="$errors->get('note')" />
                        </div>
                        <x-button type="submit">Update status</x-button>
                    </form>
                </x-card>
            @endif

            @if ($refundable->isNotEmpty() && auth()->user()->can('refund', $order))
                <x-card title="Refund">
                    <form method="POST" action="{{ route('orders.refunds.store', $order) }}" class="space-y-4" onsubmit="return confirm('Send this refund to the payment gateway?')">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $refundKey) }}">
                        @if ($refundable->count() > 1)
                            <div>
                                <x-label for="payment_id" value="Payment" />
                                <div class="mt-1">
                                    <x-select id="payment_id" name="payment_id">
                                        @foreach ($refundable as $payment)
                                            <option value="{{ $payment->uuid }}">{{ $payment->gateway_payment_id }} · {{ $money::format(($payment->amountPaise() - $payment->refundedPaise()) / 100) }} left</option>
                                        @endforeach
                                    </x-select>
                                </div>
                            </div>
                        @else
                            @php($payment = $refundable->first())
                            <input type="hidden" name="payment_id" value="{{ $payment->uuid }}">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Up to {{ $money::format(($payment->amountPaise() - $payment->refundedPaise()) / 100) }} can be refunded.</p>
                        @endif
                        <div>
                            <x-label for="amount" value="Amount (₹)" />
                            <div class="mt-1"><x-input id="amount" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required /></div>
                            <x-input-error :messages="$errors->get('amount')" />
                        </div>
                        <div>
                            <x-label for="refund_reason" value="Reason" />
                            <div class="mt-1"><x-input id="refund_reason" name="reason" :value="old('reason')" required /></div>
                            <x-input-error :messages="$errors->get('reason')" />
                        </div>
                        <x-button type="submit">Refund</x-button>
                    </form>
                </x-card>
            @endif

            @if ($canReturn && auth()->user()->can('update', $order) && (! $hasOnlinePayment || auth()->user()->can('refund', $order)))
                <x-card title="Mark returned">
                    <form method="POST" action="{{ route('orders.return', $order) }}" class="space-y-4" onsubmit="return confirm('Mark the whole order as returned?')">
                        @csrf
                        <p class="text-sm text-gray-500 dark:text-gray-400">Returns cover the whole order.</p>
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                            <input type="hidden" name="restock" value="0">
                            <x-checkbox name="restock" value="1" checked /> Put the items back in stock
                        </label>
                        @if ($hasOnlinePayment)
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                                <input type="hidden" name="refund" value="0">
                                <x-checkbox name="refund" value="1" checked /> Refund what is left of the online payment
                            </label>
                        @else
                            <input type="hidden" name="refund" value="0">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Cash orders are refunded outside the system.</p>
                        @endif
                        <div>
                            <x-label for="return_note" value="Note" />
                            <div class="mt-1"><x-input id="return_note" name="note" /></div>
                        </div>
                        <x-button type="submit" variant="secondary">Mark returned</x-button>
                    </form>
                </x-card>
            @endif

            @if ($canCancel && auth()->user()->can('cancel', $order))
                <x-card title="Cancel order">
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="space-y-4" onsubmit="return confirm('Cancel this order? Stock is released and online payments are refunded.')">
                        @csrf
                        <div>
                            <x-label for="reason" value="Reason" />
                            <div class="mt-1"><x-input id="reason" name="reason" required /></div>
                            <x-input-error :messages="$errors->get('reason')" />
                        </div>
                        <x-button type="submit" variant="secondary">Cancel order</x-button>
                    </form>
                </x-card>
            @endif

            <x-card title="Customer">
                <div class="text-sm text-gray-700 dark:text-gray-200">
                    <div class="font-medium">{{ $order->shopper?->name ?? '—' }}</div>
                    <div>{{ $order->shopper?->email }}</div>
                    <div>{{ $order->shopper?->phone }}</div>
                </div>
            </x-card>

            @foreach (['Shipping address' => $shipping, 'Billing address' => $billing] as $label => $address)
                @if ($address)
                    <x-card :title="$label">
                        <address class="text-sm not-italic text-gray-700 dark:text-gray-200">
                            <div class="font-medium">{{ $address->recipient_name }}</div>
                            <div>{{ $address->line1 }}</div>
                            @if ($address->line2)<div>{{ $address->line2 }}</div>@endif
                            @if ($address->landmark)<div>{{ $address->landmark }}</div>@endif
                            <div>{{ $address->city }}, {{ $address->state_name }} {{ $address->postal_code }}</div>
                            <div>{{ $address->phone }}</div>
                            @if ($address->gstin)<div class="mt-1 text-xs">GSTIN {{ $address->gstin }}</div>@endif
                        </address>
                    </x-card>
                @endif
            @endforeach

            @if ($order->shipment)
                <x-card title="Shipment">
                    <dl class="space-y-1 text-sm text-gray-700 dark:text-gray-200">
                        <div><dt class="inline text-gray-500">Carrier:</dt> <dd class="inline">{{ $order->shipment->carrier ?? '—' }}</dd></div>
                        <div><dt class="inline text-gray-500">Tracking:</dt> <dd class="inline">
                            @if ($order->shipment->tracking_url)
                                <a href="{{ $order->shipment->tracking_url }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">{{ $order->shipment->tracking_number ?? 'Open' }}</a>
                            @else
                                {{ $order->shipment->tracking_number ?? '—' }}
                            @endif
                        </dd></div>
                        <div><dt class="inline text-gray-500">Shipped:</dt> <dd class="inline">{{ $order->shipment->shipped_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }}</dd></div>
                        <div><dt class="inline text-gray-500">Delivered:</dt> <dd class="inline">{{ $order->shipment->delivered_at?->timezone($tz)->format('d M Y, H:i') ?? '—' }}</dd></div>
                    </dl>
                </x-card>
            @endif
        </div>
    </div>
</x-app-layout>
