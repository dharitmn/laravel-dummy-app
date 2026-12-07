<?php

declare(strict_types=1);

namespace App\Modules\Order\Enums;

/**
 * Money side of an order. Cash on delivery stays pending until delivery is recorded.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::PartiallyRefunded => 'Partly refunded',
            self::Refunded => 'Refunded',
            self::Voided => 'Voided',
        };
    }

    /** Badge colour on the admin screens. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'yellow',
            self::Paid => 'green',
            self::Failed => 'red',
            self::PartiallyRefunded, self::Refunded => 'blue',
            self::Voided => 'gray',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return array_column(array_map(fn (self $status) => ['v' => $status->value, 'l' => $status->label()], self::cases()), 'l', 'v');
    }
}
