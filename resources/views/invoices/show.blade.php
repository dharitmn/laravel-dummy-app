@php
    /** @var array $invoice from InvoiceService::document() */
    $money = \App\Modules\Shared\Support\Money::class;
    $tz = config('shop.timezone');
    $seller = $invoice['seller'];
    $buyer = $invoice['buyer'];
    $intra = $invoice['intra_state'];
    $address = function (?array $a) {
        if (! $a) {
            return [];
        }

        return array_values(array_filter([
            $a['name'] ?? null,
            $a['line1'] ?? null,
            $a['line2'] ?? null,
            $a['landmark'] ?? null,
            trim(($a['city'] ?? '').', '.($a['state_name'] ?? '').' '.($a['postal_code'] ?? ''), ', '),
            isset($a['phone']) ? 'Phone '.$a['phone'] : null,
        ]));
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Tax invoice {{ $invoice['number'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font: 13px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #111827; background: #f3f4f6; }
        .sheet { max-width: 900px; margin: 0 auto; background: #fff; padding: 32px; border: 1px solid #e5e7eb; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; margin: 0 0 6px; }
        .row { display: flex; flex-wrap: wrap; gap: 24px; justify-content: space-between; margin-bottom: 24px; }
        .row > div { min-width: 220px; flex: 1; }
        .meta td { padding: 1px 12px 1px 0; }
        table.lines { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.lines th, table.lines td { border: 1px solid #e5e7eb; padding: 6px 8px; vertical-align: top; }
        table.lines th { background: #f9fafb; font-size: 11px; text-transform: uppercase; color: #4b5563; text-align: left; }
        .num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; width: 320px; border-collapse: collapse; }
        .totals td { padding: 4px 8px; }
        .totals tr.grand td { border-top: 2px solid #111827; font-weight: 700; font-size: 14px; }
        .muted { color: #6b7280; font-size: 12px; }
        .warn { background: #fef3c7; color: #92400e; padding: 8px 12px; margin-bottom: 16px; border-radius: 4px; }
        .actions { max-width: 900px; margin: 0 auto 12px; text-align: right; }
        .actions button { font: inherit; padding: 6px 14px; border: 1px solid #d1d5db; background: #fff; border-radius: 6px; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .sheet { border: 0; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print or save as PDF</button></div>
    <div class="sheet">
        @if (! $seller['gstin'])
            <div class="warn">The store GSTIN was not set in Settings when this invoice was issued.</div>
        @endif

        <div class="row">
            <div>
                <h1>Tax invoice</h1>
                <div><strong>{{ $seller['legal_name'] }}</strong></div>
                @if ($seller['address'])<div style="white-space: pre-line">{{ $seller['address'] }}</div>@endif
                @if ($seller['state_name'])<div>{{ $seller['state_name'] }} (state code {{ $seller['state_code'] }})</div>@endif
                @if ($seller['gstin'])<div>GSTIN <strong>{{ $seller['gstin'] }}</strong></div>@endif
            </div>
            <div>
                <table class="meta">
                    <tr><td class="muted">Invoice number</td><td><strong>{{ $invoice['number'] }}</strong></td></tr>
                    <tr><td class="muted">Invoice date</td><td>{{ $invoice['issued_at']->timezone($tz)->format('d M Y') }}</td></tr>
                    <tr><td class="muted">Order</td><td>{{ $invoice['order_number'] }}</td></tr>
                    <tr><td class="muted">Order date</td><td>{{ $invoice['order_date']?->timezone($tz)->format('d M Y') }}</td></tr>
                    <tr><td class="muted">Place of supply</td><td>{{ $invoice['place_of_supply']['state_name'] }} ({{ $invoice['place_of_supply']['state_code'] }})</td></tr>
                    <tr><td class="muted">Reverse charge</td><td>No</td></tr>
                </table>
            </div>
        </div>

        <div class="row">
            <div>
                <h2>Bill to</h2>
                @foreach ($address($buyer['billing_address']) as $line)<div>{{ $line }}</div>@endforeach
                @if ($buyer['gstin'])<div>GSTIN <strong>{{ $buyer['gstin'] }}</strong></div>@endif
            </div>
            <div>
                <h2>Ship to</h2>
                @foreach ($address($buyer['shipping_address']) as $line)<div>{{ $line }}</div>@endforeach
            </div>
        </div>

        <table class="lines">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>HSN/SAC</th>
                    <th class="num">Qty</th>
                    <th class="num">Rate</th>
                    <th class="num">Discount</th>
                    <th class="num">Taxable value</th>
                    @if ($intra)
                        <th class="num">CGST</th>
                        <th class="num">SGST</th>
                    @else
                        <th class="num">IGST</th>
                    @endif
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice['lines'] as $i => $line)
                    @php($half = rtrim(rtrim(number_format((float) $line['gst_rate'] / 2, 2), '0'), '.'))
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $line['description'] }}@if ($line['sku'])<div class="muted">{{ $line['sku'] }}</div>@endif</td>
                        <td>{{ $line['hsn_sac'] ?? '—' }}</td>
                        <td class="num">{{ $line['quantity'] }}</td>
                        <td class="num">{{ $money::format($line['unit_price']) }}</td>
                        <td class="num">{{ (float) $line['discount'] > 0 ? $money::format($line['discount']) : '—' }}</td>
                        <td class="num">{{ $money::format($line['taxable_value']) }}</td>
                        @if ($intra)
                            <td class="num">{{ $money::format($line['cgst']) }}<div class="muted">{{ $half }}%</div></td>
                            <td class="num">{{ $money::format($line['sgst']) }}<div class="muted">{{ $half }}%</div></td>
                        @else
                            <td class="num">{{ $money::format($line['igst']) }}<div class="muted">{{ $money::percent($line['gst_rate']) }}</div></td>
                        @endif
                        <td class="num">{{ $money::format($line['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td>Taxable value</td><td class="num">{{ $money::format($invoice['totals']['taxable_value']) }}</td></tr>
            @if ($intra)
                <tr><td>CGST</td><td class="num">{{ $money::format($invoice['totals']['cgst']) }}</td></tr>
                <tr><td>SGST</td><td class="num">{{ $money::format($invoice['totals']['sgst']) }}</td></tr>
            @else
                <tr><td>IGST</td><td class="num">{{ $money::format($invoice['totals']['igst']) }}</td></tr>
            @endif
            <tr class="grand"><td>Invoice total</td><td class="num">{{ $money::format($invoice['totals']['grand_total']) }}</td></tr>
        </table>

        <p class="muted">
            {{ $invoice['prices_include_gst'] ? 'Item prices include GST; the tax shown is the part of the price that is GST.' : 'GST is charged on top of the item prices.' }}
            This is a computer-generated invoice.
        </p>
    </div>
</body>
</html>
