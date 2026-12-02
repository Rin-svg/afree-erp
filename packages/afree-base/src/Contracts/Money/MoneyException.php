<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Money;

use InvalidArgumentException;

final class MoneyException extends InvalidArgumentException
{
    public static function invalidAmount(string $amount): self
    {
        return new self("Invalid monetary amount [{$amount}]: expected a decimal string such as \"1250.50\".");
    }

    public static function invalidFactor(string $factor): self
    {
        return new self("Invalid decimal factor [{$factor}].");
    }

    public static function invalidCurrency(string $currency): self
    {
        return new self("Invalid currency code [{$currency}]: expected an ISO 4217 code such as \"XAF\" or \"EUR\".");
    }

    public static function currencyMismatch(string $left, string $right): self
    {
        return new self("Cannot combine amounts in [{$left}] and [{$right}].");
    }

    public static function precisionLoss(string $value): self
    {
        return new self("Value [{$value}] has more than two decimal places and rounding was not allowed.");
    }

    public static function outOfRange(string $amount): self
    {
        return new self("Amount [{$amount}] does not fit in numeric(14,2).");
    }

    public static function invalidRatios(): self
    {
        return new self('Allocation ratios must be non-negative integers with a positive sum.');
    }
}
