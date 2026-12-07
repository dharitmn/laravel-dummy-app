<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Modules\Order\Models\Order;

/**
 * PREFIX-YYMMDD-XXXXXX (decision A16), for example ORD-261207-K7Q2MX. Random rather than
 * sequential so order numbers do not reveal sales volume. Also used as the payment
 * gateway receipt, so it stays under 40 ASCII characters.
 */
class OrderNumberGenerator
{
    /** No 0/O or 1/I, so numbers read clearly over the phone. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function next(): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) config('shop.order_number_prefix')) ?: 'ORD');
        $prefix = substr($prefix, 0, 10);

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $number = $prefix.'-'.now()->format('ymd').'-'.$suffix;
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
