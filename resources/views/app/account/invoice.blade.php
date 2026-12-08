@php($money = fn ($v) => '₹'.number_format((float) $v, 2))
<x-app-shell :title="'Invoice '.$invoice['number']" :back="route('app.orders.show', $order)" tab="account">
    <div class="rounded-xl bg-white p-4 text-sm ring-1 ring-gray-100">
        <p class="font-semibold">{{ $invoice['seller']['legal_name'] }}</p>
        <p class="text-gray-600">GSTIN {{ $invoice['seller']['gstin'] }}</p>
        <p class="mt-3">Invoice {{ $invoice['number'] }} · {{ \Illuminate\Support\Carbon::parse($invoice['issued_at'])->timezone(config('shop.timezone'))->format('j M Y') }}</p>
        <p class="text-gray-600">Order {{ $invoice['order_number'] }} · Place of supply {{ $invoice['place_of_supply']['state_name'] }}</p>
        <div class="mt-3 border-t border-gray-100 pt-2">
            @foreach ($invoice['lines'] as $line)
                <div class="py-1">
                    <div class="flex justify-between"><span class="pr-3">{{ $line['quantity'] }} × {{ $line['description'] }}</span><span>{{ $money($line['total']) }}</span></div>
                    <p class="text-xs text-gray-500">HSN/SAC {{ $line['hsn_sac'] }} · taxable {{ $money($line['taxable_value']) }} · GST {{ rtrim(rtrim($line['gst_rate'], '0'), '.') }}%</p>
                </div>
            @endforeach
        </div>
        <dl class="mt-2 space-y-1 border-t border-gray-100 pt-2">
            <div class="flex justify-between"><dt>Taxable value</dt><dd>{{ $money($invoice['totals']['taxable_value']) }}</dd></div>
            @if ($invoice['intra_state'])
                <div class="flex justify-between"><dt>CGST</dt><dd>{{ $money($invoice['totals']['cgst']) }}</dd></div>
                <div class="flex justify-between"><dt>SGST</dt><dd>{{ $money($invoice['totals']['sgst']) }}</dd></div>
            @else
                <div class="flex justify-between"><dt>IGST</dt><dd>{{ $money($invoice['totals']['igst']) }}</dd></div>
            @endif
            <div class="flex justify-between font-semibold"><dt>Total</dt><dd>{{ $money($invoice['totals']['grand_total']) }}</dd></div>
        </dl>
    </div>
    {{-- The printable invoice is a signed page on the shop's server (valid 30 minutes). --}}
    <a href="{{ $invoice['download_url'] }}" class="mt-4 block rounded-lg bg-indigo-600 px-4 py-3 text-center font-semibold text-white">Open printable invoice</a>
</x-app-shell>
