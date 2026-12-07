<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The last invoice number used in one financial year. Locked FOR UPDATE while a number is
 * taken, so numbers are consecutive with no gaps (decision D8).
 */
#[Fillable(['financial_year', 'last_number'])]
class InvoiceSequence extends Model
{
    protected function casts(): array
    {
        return ['last_number' => 'integer'];
    }
}
