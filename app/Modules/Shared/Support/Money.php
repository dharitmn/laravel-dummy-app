<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Modules\Settings\Services\SettingsService;

/**
 * Display helpers for money held as decimal strings. Formatting is done by hand
 * rather than with intl, because the PHP runtime on phones may not ship intl.
 */
final class Money
{
    private const SYMBOLS = ['INR' => '₹', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    /**
     * Format an amount with the store currency, for example "₹1,23,456.50" in INR.
     */
    public static function format(string|int|float|null $amount, ?string $currency = null): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $currency = strtoupper($currency ?? (string) app(SettingsService::class)->get('app.currency', 'INR'));
        $prefix = self::SYMBOLS[$currency] ?? $currency.' ';

        $value = number_format((float) $amount, 2, '.', '');
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = explode('.', ltrim($value, '-'));

        $grouped = $currency === 'INR' ? self::indianGrouping($whole) : number_format((int) $whole);

        return ($negative ? '-' : '').$prefix.$grouped.'.'.$fraction;
    }

    /**
     * Percentage without trailing zeros: "18.00" -> "18%", "0.25" -> "0.25%".
     */
    public static function percent(string|int|float|null $rate): string
    {
        if ($rate === null || $rate === '') {
            return '—';
        }

        return rtrim(rtrim(number_format((float) $rate, 2, '.', ''), '0'), '.').'%';
    }

    /** 1234567 -> 12,34,567 */
    private static function indianGrouping(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $rest = strrev(substr($digits, 0, -3));

        return strrev(implode(',', str_split($rest, 2))).','.$lastThree;
    }
}
