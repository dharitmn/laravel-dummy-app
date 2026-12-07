<?php

declare(strict_types=1);

namespace App\Modules\Order\Enums;

/**
 * Order lifecycle (decision A16). Online orders start at pending_payment; cash on delivery
 * orders start at confirmed. cancelled, payment_failed and returned are final.
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case PaymentFailed = 'payment_failed';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::Packed => 'Packed',
            self::Shipped => 'Shipped',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::PaymentFailed => 'Payment failed',
            self::Returned => 'Returned',
        };
    }

    /** Badge colour on the admin screens. */
    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'yellow',
            self::Confirmed, self::Processing => 'blue',
            self::Packed, self::Shipped, self::OutForDelivery => 'indigo',
            self::Delivered => 'green',
            self::PaymentFailed => 'red',
            self::Cancelled, self::Returned => 'gray',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return array_column(array_map(fn (self $status) => ['v' => $status->value, 'l' => $status->label()], self::cases()), 'l', 'v');
    }

    /**
     * Statuses a staff member may move an order to from this one. Payment-driven moves
     * (pending_payment -> confirmed / payment_failed) are made by the payment service.
     *
     * @return list<self>
     */
    public function staffTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Cancelled],
            self::Confirmed => [self::Processing, self::Packed, self::Shipped, self::Cancelled],
            self::Processing => [self::Packed, self::Shipped, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::OutForDelivery, self::Delivered, self::Returned],
            self::OutForDelivery => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            default => [],
        };
    }

    /** The shopper may cancel until the order is packed. */
    public function shopperCanCancel(): bool
    {
        return in_array($this, [self::PendingPayment, self::Confirmed, self::Processing], true);
    }

    /** Stock has left the warehouse count (sold) for this order. */
    public function hasShipped(): bool
    {
        return in_array($this, [self::Shipped, self::OutForDelivery, self::Delivered, self::Returned], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Cancelled, self::PaymentFailed, self::Returned], true);
    }
}
