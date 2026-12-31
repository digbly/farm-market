<?php

namespace App\Support;

use InvalidArgumentException;
use Modules\Ecommerce\Support\Currency;
use Modules\Ecommerce\Support\Money;

/**
 * Formats the integer minor units stored by the ecommerce module for display.
 * Currency metadata and decimal rules come from the module's Currency helper.
 */
class Price
{
    public static function currency(): string
    {
        return Currency::base();
    }

    public static function format(?int $minor, ?string $currency = null): string
    {
        $currency ??= self::currency();
        $minor ??= 0;

        if (self::usesVietnameseFormat()) {
            return self::formatVietnamese($minor, $currency);
        }

        return Money::format($minor, $currency);
    }

    /**
     * Currency symbol as displayed in the active locale. USD is shown as "US$"
     * in Vietnamese so the dollar amount is unambiguous.
     */
    public static function symbol(?string $currency = null): string
    {
        $currency ??= self::currency();
        $symbol = Currency::symbol($currency);

        if (self::usesVietnameseFormat() && $currency === 'USD' && $symbol === '$') {
            return 'US$';
        }

        return $symbol;
    }

    /**
     * Whether the active locale uses Vietnamese number formatting.
     */
    public static function usesVietnameseFormat(?string $locale = null): bool
    {
        $locale = str_replace('_', '-', strtolower($locale ?? app()->getLocale()));

        return str_starts_with($locale, 'vi');
    }

    protected static function formatVietnamese(int $minor, string $currency): string
    {
        $decimals = Currency::decimals($currency);
        $negative = $minor < 0;
        $absolute = $negative ? -$minor : $minor;

        if ($decimals > 0) {
            $factor = 10 ** $decimals;
            $number = number_format(intdiv($absolute, $factor), 0, ',', '.')
                .','.str_pad((string) ($absolute % $factor), $decimals, '0', STR_PAD_LEFT);
        } else {
            $number = number_format($absolute, 0, ',', '.');
        }

        return ($negative ? '-' : '').$number.' '.self::symbol($currency);
    }

    /**
     * Convert a whole currency amount typed in a filter form to minor units.
     */
    public static function fromInput(mixed $amount): ?int
    {
        if ($amount === null || $amount === '' || ! is_numeric($amount)) {
            return null;
        }

        $currency = self::currency();
        $decimals = Currency::decimals($currency);
        $normalized = number_format((float) $amount, $decimals, '.', '');

        try {
            $minor = Money::toCents($normalized, $currency);
        } catch (InvalidArgumentException) {
            return null;
        }

        return max(0, $minor);
    }
}
