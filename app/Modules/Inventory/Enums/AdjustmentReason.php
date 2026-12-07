<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Enums;

/**
 * Why staff changed stock by hand. Required on every adjustment.
 */
enum AdjustmentReason: string
{
    case Received = 'received';
    case StockCount = 'stock_count';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Correction = 'correction';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Stock received',
            self::StockCount => 'Stock count',
            self::Damaged => 'Damaged or expired',
            self::Lost => 'Lost or stolen',
            self::Correction => 'Correction of an earlier entry',
            self::Other => 'Other (explain in the note)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $reason) => [$reason->value => $reason->label()])->all();
    }
}
