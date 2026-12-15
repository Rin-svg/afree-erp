<?php

declare(strict_types=1);

namespace Afree\Purchase\Http\Web;

/**
 * Displays a decimal amount for the current locale without converting it to
 * a float: "1 500 000,00 XAF" in French, "1,500,000.00 XAF" in English.
 */
final class MoneyFormat
{
    public static function display(string $amount, string $currency, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $negative = str_starts_with($amount, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($amount, '-'), 2), 2, '00');
        [$thousands, $decimal] = str_starts_with($locale, 'fr') ? ["\u{202F}", ','] : [',', '.'];

        $grouped = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', $thousands, $integer);

        return ($negative ? '-' : '').$grouped.$decimal.str_pad(substr($fraction, 0, 2), 2, '0').' '.$currency;
    }
}
