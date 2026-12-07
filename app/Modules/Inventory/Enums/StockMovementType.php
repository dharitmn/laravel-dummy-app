<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Enums;

/**
 * Kinds of stock movement. Phase 3 writes adjustments only; the order-driven types are
 * written by checkout, cancellation and returns in Phase 4 (decision A7).
 */
enum StockMovementType: string
{
    /** Manual change to on_hand by staff, with an AdjustmentReason. */
    case Adjustment = 'adjustment';
    /** Stock leaves on an order (on_hand down). */
    case Sale = 'sale';
    /** Returned goods put back into stock (on_hand up). */
    case Return = 'return';
    /** Held for an order awaiting online payment (reserved up). */
    case Reservation = 'reservation';
    /** A reservation expired or was paid and converted (reserved down). */
    case Release = 'release';
    /** A cancelled order puts its stock back (on_hand up). */
    case Cancellation = 'cancellation';

    public function label(): string
    {
        return match ($this) {
            self::Adjustment => 'Adjustment',
            self::Sale => 'Sale',
            self::Return => 'Return',
            self::Reservation => 'Reservation',
            self::Release => 'Release',
            self::Cancellation => 'Cancellation',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Adjustment => 'indigo',
            self::Sale => 'blue',
            self::Return, self::Cancellation => 'green',
            self::Reservation, self::Release => 'yellow',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
