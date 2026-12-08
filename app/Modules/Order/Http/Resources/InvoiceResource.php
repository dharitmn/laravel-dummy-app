<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Resources;

use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * A GST invoice for the shopper and staff APIs. download_url opens the printable invoice
 * without signing in and stops working after 30 minutes.
 *
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    public const LINK_MINUTES = 30;

    public const NOT_ISSUED = 'This order has no invoice yet. It is issued when the order ships.';

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $document = app(InvoiceService::class)->document($this->resource);

        return [
            ...$document,
            'issued_at' => $document['issued_at']?->toIso8601String(),
            'order_date' => $document['order_date']?->toIso8601String(),
            'download_url' => self::downloadUrl($this->resource),
        ];
    }

    /**
     * A signed link to the printable invoice, valid for LINK_MINUTES. Used by the API and by
     * the storefront website's order page.
     */
    public static function downloadUrl(Invoice $invoice): string
    {
        return URL::temporarySignedRoute('shop.invoices.signed', now()->addMinutes(self::LINK_MINUTES), ['invoice' => $invoice->uuid]);
    }
}
