<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Money;

use JsonSerializable;
use Stringable;

/**
 * Immutable monetary amount stored as an integer number of cents.
 *
 * Amounts map to PostgreSQL numeric(14,2): at most twelve integer digits and
 * two decimals. Floats are never accepted; amounts and factors are decimal
 * strings (or integers) and every multiplication is done with bcmath.
 */
final readonly class Money implements JsonSerializable, Stringable
{
    public const int SCALE = 2;

    /** Largest absolute amount, in cents, that numeric(14,2) can hold. */
    public const int MAX_MINOR = 99_999_999_999_999;

    private const string DECIMAL_PATTERN = '/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/';

    private function __construct(
        private int $minor,
        private string $currency,
    ) {}

    /**
     * Builds an amount from a decimal string. More than two decimals are only
     * accepted with an explicit rounding mode.
     */
    public static function of(string|int $amount, string $currency, Rounding $rounding = Rounding::Unnecessary): self
    {
        $value = self::normalizeDecimal((string) $amount, MoneyException::invalidAmount(...));
        $minor = self::roundToInteger(bcmul($value, '100', 20), $rounding);

        return self::fromMinor(self::toInt($minor, (string) $amount), $currency);
    }

    public static function fromMinor(int $minor, string $currency): self
    {
        if (abs($minor) > self::MAX_MINOR) {
            throw MoneyException::outOfRange((string) $minor);
        }

        return new self($minor, self::normalizeCurrency($currency));
    }

    public static function zero(string $currency): self
    {
        return self::fromMinor(0, $currency);
    }

    public function minor(): int
    {
        return $this->minor;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    /**
     * Decimal representation with exactly two decimals, suitable for a
     * numeric(14,2) column ("-1250.50").
     */
    public function amount(): string
    {
        $absolute = str_pad((string) abs($this->minor), 3, '0', STR_PAD_LEFT);
        $sign = $this->minor < 0 ? '-' : '';

        return $sign.substr($absolute, 0, -2).'.'.substr($absolute, -2);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::fromMinor($this->minor + $other->minor, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::fromMinor($this->minor - $other->minor, $this->currency);
    }

    /**
     * Multiplies by an exact decimal factor such as a quantity ("2.500") or a
     * tax rate ("0.1925").
     */
    public function multipliedBy(string|int $factor, Rounding $rounding = Rounding::HalfUp): self
    {
        $value = self::normalizeDecimal((string) $factor, MoneyException::invalidFactor(...));
        $minor = self::roundToInteger(bcmul((string) $this->minor, $value, 20), $rounding);

        return self::fromMinor(self::toInt($minor, $this->amount().' x '.$factor), $this->currency);
    }

    public function negated(): self
    {
        return self::fromMinor(-$this->minor, $this->currency);
    }

    public function absolute(): self
    {
        return self::fromMinor(abs($this->minor), $this->currency);
    }

    /**
     * Splits the amount according to integer ratios without losing a cent:
     * the remainder is distributed one cent at a time to the first shares.
     *
     * @return list<self>
     */
    public function allocate(int ...$ratios): array
    {
        $total = 0;

        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw MoneyException::invalidRatios();
            }

            $total += $ratio;
        }

        if ($ratios === [] || $total === 0) {
            throw MoneyException::invalidRatios();
        }

        $absolute = abs($this->minor);
        $sign = $this->minor < 0 ? -1 : 1;
        $shares = [];
        $allocated = 0;

        foreach ($ratios as $ratio) {
            $share = intdiv($absolute * $ratio, $total);
            $shares[] = $share;
            $allocated += $share;
        }

        $remainder = $absolute - $allocated;

        for ($index = 0; $remainder > 0; $index++) {
            if ($ratios[$index] === 0) {
                continue;
            }

            $shares[$index]++;
            $remainder--;
        }

        return array_map(
            fn (int $share): self => self::fromMinor($sign * $share, $this->currency),
            $shares,
        );
    }

    public function compareTo(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->minor <=> $other->minor;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->minor === $other->minor;
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }

    public function isPositive(): bool
    {
        return $this->minor > 0;
    }

    /**
     * @return array{amount: string, currency: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'amount' => $this->amount(),
            'currency' => $this->currency,
        ];
    }

    public function __toString(): string
    {
        return $this->amount().' '.$this->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw MoneyException::currencyMismatch($this->currency, $other->currency);
        }
    }

    private static function normalizeCurrency(string $currency): string
    {
        $normalized = strtoupper(trim($currency));

        if (preg_match('/^[A-Z]{3}$/', $normalized) !== 1) {
            throw MoneyException::invalidCurrency($currency);
        }

        return $normalized;
    }

    /**
     * @param  callable(string): MoneyException  $error
     */
    private static function normalizeDecimal(string $value, callable $error): string
    {
        $trimmed = trim($value);

        if (preg_match(self::DECIMAL_PATTERN, $trimmed) !== 1) {
            throw $error($value);
        }

        return $trimmed;
    }

    private static function toInt(string $integer, string $source): int
    {
        if (bccomp(ltrim($integer, '-'), (string) self::MAX_MINOR, 0) === 1) {
            throw MoneyException::outOfRange($source);
        }

        return (int) $integer;
    }

    /**
     * Rounds a decimal string to an integer string using the given mode.
     */
    private static function roundToInteger(string $value, Rounding $rounding): string
    {
        $negative = str_starts_with($value, '-');
        $absolute = $negative ? substr($value, 1) : $value;
        $integer = bcadd($absolute, '0', 0);
        $fraction = bcsub($absolute, $integer, 20);
        $fractionSign = bccomp($fraction, '0', 20);

        if ($fractionSign === 0) {
            return self::applySign($integer, $negative);
        }

        $roundAway = match ($rounding) {
            Rounding::Unnecessary => throw MoneyException::precisionLoss(
                ($negative ? '-' : '').bcdiv($absolute, '100', 20),
            ),
            Rounding::Down => false,
            Rounding::Up => true,
            Rounding::HalfUp => bccomp($fraction, '0.5', 20) >= 0,
            Rounding::HalfEven => match (bccomp($fraction, '0.5', 20)) {
                1 => true,
                -1 => false,
                default => bcmod($integer, '2') === '1',
            },
        };

        if ($roundAway) {
            $integer = bcadd($integer, '1', 0);
        }

        return self::applySign($integer, $negative);
    }

    private static function applySign(string $integer, bool $negative): string
    {
        return $negative && $integer !== '0' ? '-'.$integer : $integer;
    }
}
