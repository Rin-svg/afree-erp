<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

use InvalidArgumentException;

/**
 * Stock quantity with three decimals, stored as an integer number of
 * thousandths so that no float rounding can creep into stock figures.
 */
final readonly class Quantity
{
    private function __construct(public int $thousandths) {}

    /** Accepts "12", "12.5", "-0.250"; at most three decimals. */
    public static function of(string $value): self
    {
        $value = trim($value);

        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $value, $parts) !== 1) {
            throw new InvalidArgumentException("Quantité invalide : [{$value}].");
        }

        $thousandths = (int) $parts[2] * 1000 + (int) str_pad($parts[3] ?? '', 3, '0');

        return new self($parts[1] === '-' ? -$thousandths : $thousandths);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function plus(self $other): self
    {
        return new self($this->thousandths + $other->thousandths);
    }

    public function minus(self $other): self
    {
        return new self($this->thousandths - $other->thousandths);
    }

    public function isZero(): bool
    {
        return $this->thousandths === 0;
    }

    public function isNegative(): bool
    {
        return $this->thousandths < 0;
    }

    /** "12.500", "-0.250" */
    public function format(): string
    {
        $absolute = abs($this->thousandths);
        $sign = $this->thousandths < 0 ? '-' : '';

        return $sign.intdiv($absolute, 1000).'.'.str_pad((string) ($absolute % 1000), 3, '0', STR_PAD_LEFT);
    }
}
