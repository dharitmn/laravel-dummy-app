<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Modules\Shared\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A GST tax invoice for one order (decision D8). Never edited after it is issued; the
 * order's items are immutable snapshots, so the invoice lines come from them.
 *
 * @property array<string, mixed> $seller
 * @property array<string, mixed> $buyer
 */
#[Fillable([
    'order_id', 'number', 'financial_year', 'sequence', 'issued_at', 'seller', 'buyer', 'supply_type',
    'place_of_supply_state_code', 'currency', 'taxable_total', 'cgst_total', 'sgst_total', 'igst_total',
    'tax_total', 'grand_total',
])]
class Invoice extends Model
{
    use HasUuid;

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'issued_at' => 'datetime',
            'seller' => 'array',
            'buyer' => 'array',
            'taxable_total' => 'decimal:2',
            'cgst_total' => 'decimal:2',
            'sgst_total' => 'decimal:2',
            'igst_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
