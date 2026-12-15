<?php

declare(strict_types=1);

namespace Afree\Catalog\Domain;

use Afree\Base\Contracts\Money\Money;

/**
 * Price arithmetic of the catalogue, always through Money (integer cents),
 * never with float. Percentages are decimal strings such as "19.2500".
 */
final class PriceCalculator
{
    public function priceAfterDiscount(Money $unitPrice, string $discountPercent): Money
    {
        $remainingRatio = bcdiv(bcsub('100', $discountPercent, 4), '100', 6);

        return $unitPrice->multipliedBy($remainingRatio);
    }

    public function taxAmount(Money $amountExcludingTax, string $taxRatePercent): Money
    {
        return $amountExcludingTax->multipliedBy(bcdiv($taxRatePercent, '100', 6));
    }

    public function priceIncludingTax(Money $amountExcludingTax, string $taxRatePercent): Money
    {
        return $amountExcludingTax->plus($this->taxAmount($amountExcludingTax, $taxRatePercent));
    }
}
