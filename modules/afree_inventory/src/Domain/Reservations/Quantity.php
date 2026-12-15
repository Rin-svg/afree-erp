<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain\Reservations;

use InvalidArgumentException;

/**
 * Quantité de stock en milli-unités entières : jamais de flottant.
 *
 * La base stocke numeric(14,3) : trois décimales au maximum et 11 chiffres
 * avant la virgule. Toutes les comparaisons et les additions se font donc sur
 * des entiers.
 */
final readonly class Quantity
{
    public const int SCALE = 3;

    /** 99 999 999 999,999 exprimé en milli-unités. */
    public const int MAX_MILLI = 99_999_999_999_999;

    private function __construct(
        private int $milli,
    ) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromDecimal(string $value): self
    {
        $trimmed = trim($value);

        if (preg_match('/^\d{1,11}(?:\.\d{1,3})?$/', $trimmed) !== 1) {
            throw new InvalidArgumentException(
                "Quantité invalide [{$value}] : trois décimales au maximum, format décimal uniquement.",
            );
        }

        [$units, $fraction] = array_pad(explode('.', $trimmed), 2, '');

        /** @var int $units */
        $milli = (int) $units * 1000 + (int) str_pad($fraction, self::SCALE, '0');

        if ($milli > self::MAX_MILLI) {
            throw new InvalidArgumentException("Quantité [{$value}] hors limites.");
        }

        return new self($milli);
    }

    public function milli(): int
    {
        return $this->milli;
    }

    public function toDecimal(): string
    {
        return intdiv($this->milli, 1000).'.'.str_pad((string) ($this->milli % 1000), self::SCALE, '0', STR_PAD_LEFT);
    }

    public function isPositive(): bool
    {
        return $this->milli > 0;
    }

    public function greaterThanOrEqualTo(self $other): bool
    {
        return $this->milli >= $other->milli;
    }

    public function plus(self $other): self
    {
        $sum = $this->milli + $other->milli;

        if ($sum > self::MAX_MILLI) {
            throw new InvalidArgumentException('La quantité dépasse la limite autorisée.');
        }

        return new self($sum);
    }

    public function minus(self $other): self
    {
        $difference = $this->milli - $other->milli;

        if ($difference < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas devenir négative.');
        }

        return new self($difference);
    }

    public function __toString(): string
    {
        return $this->toDecimal();
    }
}
