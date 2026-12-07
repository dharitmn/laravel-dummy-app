<?php

declare(strict_types=1);

namespace App\Modules\Report\Services;

use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Payment\Models\Refund;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Sales and GST figures for the dashboard, the sales report screen, its CSV exports and
 * the staff API. Days are calendar days in shop.timezone; money is summed in paise and
 * returned as two-decimal strings.
 *
 * Sales are orders placed in the period that were not cancelled and did not fail or wait
 * for payment. Refunds are refunds processed in the period. GST figures come from the
 * invoices issued in the period (D8), which is what a GST return is built from.
 */
class SalesReportService
{
    /** Longest period one report covers. */
    public const MAX_DAYS = 366;

    /** Products listed under "top products". */
    public const TOP_PRODUCTS = 10;

    /**
     * @return list<string>
     */
    public static function unsoldStatuses(): array
    {
        return [OrderStatus::PendingPayment->value, OrderStatus::PaymentFailed->value, OrderStatus::Cancelled->value];
    }

    /**
     * Today's numbers for the dashboard.
     *
     * @return array<string, mixed>
     */
    public function today(): array
    {
        $start = CarbonImmutable::now(config('shop.timezone'))->startOfDay();
        $sold = $this->soldBetween($start, $start->addDay());

        return [
            'orders_today' => (clone $sold)->count(),
            'sales_today' => self::money((int) round((float) (clone $sold)->sum('grand_total') * 100)),
            'to_fulfil' => Order::query()->whereIn('status', [OrderStatus::Confirmed->value, OrderStatus::Processing->value, OrderStatus::Packed->value])->count(),
            'awaiting_payment' => Order::query()->where('status', OrderStatus::PendingPayment->value)->count(),
            // Orders where a refund failed and the money has not all gone back (K32).
            'failed_refunds' => Order::query()
                ->whereHas('refunds', fn (Builder $query) => $query->where('status', Refund::FAILED))
                ->where('payment_status', '!=', 'refunded')
                ->count(),
        ];
    }

    /**
     * The sales report for whole days $from to $to (inclusive), in shop.timezone.
     *
     * @return array<string, mixed>
     */
    public function report(CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $zone = config('shop.timezone');

        $days = [];
        for ($day = $start; $day < $end; $day = $day->addDay()) {
            $days[$day->toDateString()] = ['date' => $day->toDateString(), 'orders' => 0, 'sales' => 0, 'refunds' => 0];
        }

        foreach ($this->soldBetween($start, $end)->select(['placed_at', 'grand_total'])->orderBy('id')->toBase()->lazy() as $order) {
            $key = CarbonImmutable::parse($order->placed_at, 'UTC')->setTimezone($zone)->toDateString();
            if (! isset($days[$key])) {
                continue;
            }
            $days[$key]['orders']++;
            $days[$key]['sales'] += (int) round((float) $order->grand_total * 100);
        }

        foreach (Refund::query()->where('status', Refund::PROCESSED)->where('processed_at', '>=', $start->utc())->where('processed_at', '<', $end->utc())->select(['processed_at', 'amount'])->orderBy('id')->toBase()->lazy() as $refund) {
            $key = CarbonImmutable::parse($refund->processed_at, 'UTC')->setTimezone($zone)->toDateString();
            if (isset($days[$key])) {
                $days[$key]['refunds'] += (int) round((float) $refund->amount * 100);
            }
        }

        $totals = ['orders' => 0, 'sales' => 0, 'refunds' => 0];
        foreach ($days as $row) {
            foreach ($totals as $key => $value) {
                $totals[$key] += $row[$key];
            }
        }

        return [
            'from' => $start->toDateString(),
            'to' => $end->subDay()->toDateString(),
            'timezone' => $zone,
            'totals' => [
                'orders' => $totals['orders'],
                'sales' => self::money($totals['sales']),
                'refunds' => self::money($totals['refunds']),
                'net' => self::money($totals['sales'] - $totals['refunds']),
                'average_order' => self::money($totals['orders'] > 0 ? intdiv($totals['sales'], $totals['orders']) : 0),
            ],
            'days' => array_values(array_map(fn (array $row) => [
                'date' => $row['date'],
                'orders' => $row['orders'],
                'sales' => self::money($row['sales']),
                'refunds' => self::money($row['refunds']),
                'net' => self::money($row['sales'] - $row['refunds']),
            ], $days)),
            'top_products' => $this->topProducts($start, $end),
            'gst' => $this->gst($start, $end),
        ];
    }

    /**
     * Best sellers by units in the period (sold orders only), with what they brought in.
     *
     * @return list<array{product_id: int, name: string, units: int, sales: string}>
     */
    private function topProducts(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return OrderItem::query()->toBase()
            ->whereIn('order_id', $this->soldBetween($start, $end)->select('id'))
            ->groupBy('product_id')
            ->selectRaw('product_id, max(product_name) as name, sum(quantity) as units, sum(line_total) as sales')
            ->orderByDesc('units')
            ->orderBy('product_id')
            ->limit(self::TOP_PRODUCTS)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'name' => (string) $row->name,
                'units' => (int) $row->units,
                'sales' => self::money((int) round((float) $row->sales * 100)),
            ])
            ->all();
    }

    /**
     * One row per invoice issued in the period, for the GST invoice register CSV.
     *
     * @return LazyCollection<int, array<string, string>>
     */
    public function invoiceRegister(CarbonImmutable $from, CarbonImmutable $to): LazyCollection
    {
        [$start, $end] = $this->bounds($from, $to);
        $zone = config('shop.timezone');
        $states = config('india.gst_states');

        return $this->invoicesBetween($start, $end)
            ->with('order:id,number')
            ->orderBy('issued_at')
            ->orderBy('id')
            ->lazy()
            ->map(fn (Invoice $invoice) => [
                'invoice_number' => $invoice->number,
                'invoice_date' => $invoice->issued_at->setTimezone($zone)->toDateString(),
                'order_number' => (string) $invoice->order?->number,
                'buyer_name' => (string) ($invoice->buyer['name'] ?? ''),
                'buyer_gstin' => (string) ($invoice->buyer['gstin'] ?? ''),
                'place_of_supply' => $invoice->place_of_supply_state_code.'-'.($states[$invoice->place_of_supply_state_code] ?? ''),
                'supply_type' => $invoice->supply_type,
                'taxable_value' => $invoice->taxable_total,
                'cgst' => $invoice->cgst_total,
                'sgst' => $invoice->sgst_total,
                'igst' => $invoice->igst_total,
                'invoice_total' => $invoice->grand_total,
            ]);
    }

    /**
     * Checks a requested period and turns it into [start, end) in shop.timezone.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function bounds(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $zone = config('shop.timezone');
        $start = CarbonImmutable::parse($from->toDateString(), $zone)->startOfDay();
        $end = CarbonImmutable::parse($to->toDateString(), $zone)->startOfDay()->addDay();

        return [$start, $end];
    }

    /**
     * GST on invoices issued in the period: totals, and the taxable value and tax by GST
     * rate (goods) plus shipping.
     *
     * @return array<string, mixed>
     */
    private function gst(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $invoices = $this->invoicesBetween($start, $end);
        $paise = fn ($value) => (int) round((float) $value * 100);

        $totals = (clone $invoices)->toBase()->selectRaw(
            'count(*) as invoices, coalesce(sum(taxable_total), 0) as taxable, coalesce(sum(cgst_total), 0) as cgst, '
            .'coalesce(sum(sgst_total), 0) as sgst, coalesce(sum(igst_total), 0) as igst, coalesce(sum(grand_total), 0) as total'
        )->first();

        $orderIds = (clone $invoices)->select('order_id');

        $byRate = OrderItem::query()->toBase()
            ->whereIn('order_id', $orderIds)
            ->groupBy('gst_rate')
            ->orderBy('gst_rate')
            ->selectRaw('gst_rate, sum(taxable_value) as taxable, sum(cgst_amount) as cgst, sum(sgst_amount) as sgst, sum(igst_amount) as igst')
            ->get();

        $rows = $byRate->map(fn ($row) => [
            'label' => rtrim(rtrim(number_format((float) $row->gst_rate, 2, '.', ''), '0'), '.').'% GST',
            'taxable_value' => self::money($paise($row->taxable)),
            'cgst' => self::money($paise($row->cgst)),
            'sgst' => self::money($paise($row->sgst)),
            'igst' => self::money($paise($row->igst)),
        ])->all();

        // Shipping is the part of the invoice totals that is not on the item lines.
        $shipping = [
            'taxable' => $paise($totals->taxable) - $byRate->sum(fn ($row) => $paise($row->taxable)),
            'cgst' => $paise($totals->cgst) - $byRate->sum(fn ($row) => $paise($row->cgst)),
            'sgst' => $paise($totals->sgst) - $byRate->sum(fn ($row) => $paise($row->sgst)),
            'igst' => $paise($totals->igst) - $byRate->sum(fn ($row) => $paise($row->igst)),
        ];

        if (array_filter($shipping) !== []) {
            $rows[] = [
                'label' => 'Shipping',
                'taxable_value' => self::money($shipping['taxable']),
                'cgst' => self::money($shipping['cgst']),
                'sgst' => self::money($shipping['sgst']),
                'igst' => self::money($shipping['igst']),
            ];
        }

        return [
            'invoices' => (int) $totals->invoices,
            'taxable_value' => self::money($paise($totals->taxable)),
            'cgst' => self::money($paise($totals->cgst)),
            'sgst' => self::money($paise($totals->sgst)),
            'igst' => self::money($paise($totals->igst)),
            'invoice_total' => self::money($paise($totals->total)),
            'by_rate' => $rows,
        ];
    }

    /**
     * @return Builder<Order>
     */
    private function soldBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Order::query()
            ->whereNotIn('status', self::unsoldStatuses())
            ->where('placed_at', '>=', $start->utc())
            ->where('placed_at', '<', $end->utc());
    }

    /**
     * @return Builder<Invoice>
     */
    private function invoicesBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Invoice::query()->where('issued_at', '>=', $start->utc())->where('issued_at', '<', $end->utc());
    }

    private static function money(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}
