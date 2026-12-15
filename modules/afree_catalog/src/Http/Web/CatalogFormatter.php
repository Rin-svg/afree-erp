<?php

declare(strict_types=1);

namespace Afree\Catalog\Http\Web;

/**
 * French display of decimal strings ("1234.50" → "1 234,50"), done on the
 * text itself so no amount ever goes through a float.
 */
final class CatalogFormatter
{
    public static function money(string $amount, string $currency = ''): string
    {
        $isNegative = str_starts_with($amount, '-');
        [$integerPart, $decimalPart] = array_pad(explode('.', ltrim($amount, '-'), 2), 2, '');
        $decimalPart = substr(str_pad($decimalPart, 2, '0'), 0, 2);
        $groupedIntegerPart = strrev(implode(' ', str_split(strrev($integerPart === '' ? '0' : $integerPart), 3)));
        $formattedAmount = ($isNegative ? '-' : '').$groupedIntegerPart.','.$decimalPart;

        return $currency === '' ? $formattedAmount : $formattedAmount.' '.$currency;
    }

    public static function percent(string $rate): string
    {
        [$integerPart, $decimalPart] = array_pad(explode('.', $rate, 2), 2, '');
        $decimalPart = rtrim($decimalPart, '0');

        return ($decimalPart === '' ? $integerPart : $integerPart.','.$decimalPart).' %';
    }

    /**
     * Readable value of a history change: types and statuses are translated,
     * prices are formatted, and references to other rows are not shown as raw
     * identifiers.
     */
    public static function historyValue(string $fieldName, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($fieldName) {
            'type' => __('catalog::ui.type.'.$value),
            'status' => __('catalog::ui.status.'.$value),
            'sale_price', 'cost_price' => self::money($value),
            'category_id', 'unit_id', 'tax_rate_id' => __('catalog::ui.history.changed_reference'),
            default => $value,
        };
    }
}
