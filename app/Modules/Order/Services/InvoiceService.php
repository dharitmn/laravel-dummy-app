<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Modules\Checkout\Services\TaxService;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Exceptions\OrderRuleViolation;
use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Models\InvoiceSequence;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderAddress;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * GST tax invoices (decision D8). An order gets one invoice, issued when it ships.
 * Numbers are PREFIX-YYYY-NNNNNN (INV-2627-000001): the prefix from invoice.prefix, the
 * Indian financial year (April to March, in shop.timezone) and a six-digit counter that
 * restarts each 1 April. The counter row is locked while a number is taken and the
 * invoice is written in the same transaction, so numbers are unique and have no gaps.
 */
class InvoiceService
{
    /** GST invoice numbers are at most 16 characters. */
    public const MAX_LENGTH = 16;

    public function __construct(protected SettingsService $settings)
    {
    }

    /**
     * The order's invoice, issuing it if it has none. Call while holding the order lock
     * (OrderLifecycleService does) so one order never gets two numbers.
     */
    public function issue(Order $order): Invoice
    {
        return DB::transaction(function () use ($order) {
            if ($existing = Invoice::query()->where('order_id', $order->id)->first()) {
                return $existing;
            }

            $issuedAt = now();
            $year = self::financialYear($issuedAt);
            $sequence = $this->nextSequence($year);
            $number = sprintf('%s-%s-%06d', $this->prefix(), $year, $sequence);

            if (strlen($number) > self::MAX_LENGTH) {
                throw new OrderRuleViolation("Invoice number {$number} is longer than GST allows. Shorten the invoice prefix in Settings.");
            }

            $order->loadMissing('addresses', 'shopper');

            return Invoice::query()->create([
                'order_id' => $order->id,
                'number' => $number,
                'financial_year' => $year,
                'sequence' => $sequence,
                'issued_at' => $issuedAt,
                'seller' => $this->seller(),
                'buyer' => $this->buyer($order),
                'supply_type' => $order->supply_type,
                'place_of_supply_state_code' => $order->place_of_supply_state_code,
                'currency' => $order->currency,
                'taxable_total' => $order->taxable_total,
                'cgst_total' => $order->cgst_total,
                'sgst_total' => $order->sgst_total,
                'igst_total' => $order->igst_total,
                'tax_total' => $order->tax_total,
                'grand_total' => $order->grand_total,
            ]);
        });
    }

    /**
     * Issues invoices for orders that shipped before invoices existed (Phase 5 upgrade),
     * oldest shipment first. Each gets today's date and the next number. Returns how
     * many were issued.
     */
    public function issueMissing(): int
    {
        $issued = 0;

        Order::query()
            ->whereIn('status', array_map(fn (OrderStatus $status) => $status->value, array_filter(OrderStatus::cases(), fn (OrderStatus $status) => $status->hasShipped())))
            ->whereDoesntHave('invoice')
            ->leftJoin('shipments', 'shipments.order_id', '=', 'orders.id')
            ->orderBy('shipments.shipped_at')
            ->orderBy('orders.id')
            ->pluck('orders.id')
            // Ids first: paging through a list that shrinks as invoices are issued would
            // skip orders.
            ->each(function (int $id) use (&$issued) {
                DB::transaction(function () use ($id, &$issued) {
                    $order = Order::query()->lockForUpdate()->findOrFail($id);

                    if (! $order->invoice()->exists()) {
                        $this->issue($order);
                        $issued++;
                    }
                });
            });

        return $issued;
    }

    /**
     * Financial year code: "2627" for 1 April 2026 to 31 March 2027, in the store's zone.
     */
    public static function financialYear(CarbonInterface $at): string
    {
        $local = $at->copy()->setTimezone(config('shop.timezone'));
        $start = $local->month >= 4 ? $local->year : $local->year - 1;

        return sprintf('%02d%02d', $start % 100, ($start + 1) % 100);
    }

    /**
     * Everything an invoice shows, for the printable page and the API. Money as
     * two-decimal strings.
     *
     * @return array<string, mixed>
     */
    public function document(Invoice $invoice): array
    {
        $order = $invoice->order->loadMissing('items');
        $states = config('india.gst_states');
        $m = fn ($value) => number_format((float) $value, 2, '.', '');

        $lines = $order->items->map(fn (OrderItem $item) => [
            'description' => trim($item->product_name.($item->variant_label ? ' — '.$item->variant_label : '')),
            'sku' => $item->sku,
            'hsn_sac' => $item->hsn_code,
            'quantity' => (int) $item->quantity,
            'unit_price' => $m($item->unit_price),
            'discount' => $m($item->discount),
            'taxable_value' => $m($item->taxable_value),
            'gst_rate' => $m($item->gst_rate),
            'cgst' => $m($item->cgst_amount),
            'sgst' => $m($item->sgst_amount),
            'igst' => $m($item->igst_amount),
            'total' => $m($item->line_total),
        ])->all();

        if ((float) $order->shipping_total > 0 || (float) $order->shipping_tax > 0) {
            // Shipping GST is the part of the order's tax totals not on the item lines.
            $split = fn (string $total, string $column) => (int) round((float) $order->{$total} * 100) - (int) $order->items->sum(fn (OrderItem $item) => (int) round((float) $item->{$column} * 100));

            $lines[] = [
                'description' => 'Shipping — '.$order->shipping_method_name,
                'sku' => null,
                'hsn_sac' => $this->settings->get('tax.shipping_sac_code') ?: null,
                'quantity' => 1,
                'unit_price' => $m($order->shipping_total),
                'discount' => '0.00',
                'taxable_value' => $m($order->shipping_total),
                'gst_rate' => $m($order->shipping_gst_rate ?? 0),
                'cgst' => $m($split('cgst_total', 'cgst_amount') / 100),
                'sgst' => $m($split('sgst_total', 'sgst_amount') / 100),
                'igst' => $m($split('igst_total', 'igst_amount') / 100),
                'total' => $m((float) $order->shipping_total + (float) $order->shipping_tax),
            ];
        }

        return [
            'id' => $invoice->uuid,
            'number' => $invoice->number,
            'issued_at' => $invoice->issued_at,
            'financial_year' => $invoice->financial_year,
            'order_number' => $order->number,
            'order_date' => $order->placed_at,
            'seller' => $invoice->seller,
            'buyer' => $invoice->buyer,
            'supply_type' => $invoice->supply_type,
            'intra_state' => $invoice->supply_type === TaxService::INTRA,
            'place_of_supply' => [
                'state_code' => $invoice->place_of_supply_state_code,
                'state_name' => $states[$invoice->place_of_supply_state_code] ?? null,
            ],
            'prices_include_gst' => (bool) $order->prices_include_gst,
            'reverse_charge' => false,
            'currency' => $invoice->currency,
            'lines' => $lines,
            'totals' => [
                'taxable_value' => $m($invoice->taxable_total),
                'cgst' => $m($invoice->cgst_total),
                'sgst' => $m($invoice->sgst_total),
                'igst' => $m($invoice->igst_total),
                'tax' => $m($invoice->tax_total),
                'grand_total' => $m($invoice->grand_total),
            ],
        ];
    }

    private function nextSequence(string $year): int
    {
        InvoiceSequence::query()->insertOrIgnore([
            'financial_year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var InvoiceSequence $row */
        $row = InvoiceSequence::query()->where('financial_year', $year)->lockForUpdate()->sole();
        $row->increment('last_number');

        return $row->last_number;
    }

    private function prefix(): string
    {
        return strtoupper((string) ($this->settings->get('invoice.prefix') ?: 'INV'));
    }

    /**
     * @return array<string, ?string>
     */
    private function seller(): array
    {
        $state = (string) $this->settings->get('store.state_code');

        return [
            'legal_name' => (string) ($this->settings->get('store.legal_name') ?: config('app.name')),
            'gstin' => $this->settings->get('store.gstin') ?: null,
            'address' => $this->settings->get('store.address') ?: null,
            'state_code' => $state ?: null,
            'state_name' => config('india.gst_states')[$state] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buyer(Order $order): array
    {
        $shipping = $order->addresses->firstWhere('type', 'shipping');
        $billing = $order->addresses->firstWhere('type', 'billing') ?? $shipping;

        return [
            'name' => $billing?->recipient_name ?? $order->shopper?->name,
            'email' => $order->shopper?->email,
            'gstin' => $billing?->gstin,
            'billing_address' => $billing ? $this->address($billing) : null,
            'shipping_address' => $shipping ? $this->address($shipping) : null,
        ];
    }

    /**
     * @return array<string, ?string>
     */
    private function address(OrderAddress $address): array
    {
        return [
            'name' => $address->recipient_name,
            'phone' => $address->phone,
            'line1' => $address->line1,
            'line2' => $address->line2,
            'landmark' => $address->landmark,
            'city' => $address->city,
            'state_code' => $address->state_code,
            'state_name' => $address->state_name,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
        ];
    }
}
