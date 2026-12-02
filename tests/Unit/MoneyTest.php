<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Base\Contracts\Money\Rounding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_amounts_are_parsed_from_decimal_strings_without_floats(): void
    {
        $money = Money::of('1250.5', 'xaf');

        $this->assertSame(125050, $money->minor());
        $this->assertSame('1250.50', $money->amount());
        $this->assertSame('XAF', $money->currency());
        $this->assertSame(['amount' => '1250.50', 'currency' => 'XAF'], $money->jsonSerialize());
        $this->assertSame('-0.07', Money::of('-0.07', 'EUR')->amount());
        $this->assertSame('0.00', Money::zero('EUR')->amount());
    }

    public function test_the_classic_float_trap_is_exact(): void
    {
        $sum = Money::of('0.1', 'EUR')->plus(Money::of('0.2', 'EUR'));

        $this->assertTrue($sum->equals(Money::of('0.3', 'EUR')));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAmounts(): iterable
    {
        yield 'empty' => [''];
        yield 'comma' => ['12,50'];
        yield 'exponent' => ['1e3'];
        yield 'leading zero' => ['012.50'];
        yield 'trailing dot' => ['12.'];
        yield 'text' => ['douze'];
    }

    #[DataProvider('invalidAmounts')]
    public function test_malformed_amounts_are_rejected(string $amount): void
    {
        $this->expectException(MoneyException::class);

        Money::of($amount, 'EUR');
    }

    public function test_extra_precision_requires_an_explicit_rounding_mode(): void
    {
        $this->assertSame('10.01', Money::of('10.005', 'EUR', Rounding::HalfUp)->amount());
        $this->assertSame('10.00', Money::of('10.005', 'EUR', Rounding::HalfEven)->amount());
        $this->assertSame('-10.01', Money::of('-10.005', 'EUR', Rounding::HalfUp)->amount());

        $this->expectException(MoneyException::class);
        Money::of('10.005', 'EUR');
    }

    public function test_numeric_14_2_bounds_are_enforced(): void
    {
        $this->assertSame('999999999999.99', Money::of('999999999999.99', 'EUR')->amount());

        $this->expectException(MoneyException::class);
        Money::of('1000000000000.00', 'EUR');
    }

    public function test_addition_overflow_is_rejected(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('999999999999.99', 'EUR')->plus(Money::of('0.01', 'EUR'));
    }

    public function test_currencies_cannot_be_mixed(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('1', 'EUR')->plus(Money::of('1', 'XAF'));
    }

    public function test_invalid_currency_codes_are_rejected(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('1', 'EURO');
    }

    /**
     * @return iterable<string, array{string, string, Rounding, string}>
     */
    public static function multiplications(): iterable
    {
        yield 'quantity with three decimals' => ['12.99', '2.500', Rounding::HalfUp, '32.48'];
        yield 'tax rate half up' => ['100.00', '0.19250', Rounding::HalfUp, '19.25'];
        yield 'tie half up' => ['0.05', '0.5', Rounding::HalfUp, '0.03'];
        yield 'tie half even rounds to even' => ['0.05', '0.5', Rounding::HalfEven, '0.02'];
        yield 'tie half even keeps odd away' => ['0.07', '0.5', Rounding::HalfEven, '0.04'];
        yield 'down truncates' => ['0.99', '0.5', Rounding::Down, '0.49'];
        yield 'up rounds away' => ['0.99', '0.5', Rounding::Up, '0.50'];
        yield 'negative half up' => ['-0.05', '0.5', Rounding::HalfUp, '-0.03'];
        yield 'exact product' => ['10.00', '3', Rounding::Unnecessary, '30.00'];
    }

    #[DataProvider('multiplications')]
    public function test_multiplication_uses_exact_decimal_arithmetic(
        string $amount,
        string $factor,
        Rounding $rounding,
        string $expected,
    ): void {
        $this->assertSame($expected, Money::of($amount, 'EUR')->multipliedBy($factor, $rounding)->amount());
    }

    public function test_allocation_never_loses_a_cent(): void
    {
        $shares = Money::of('100.00', 'EUR')->allocate(1, 1, 1);

        $this->assertSame(['33.34', '33.33', '33.33'], array_map(static fn (Money $m): string => $m->amount(), $shares));

        $negative = Money::of('-0.05', 'EUR')->allocate(1, 0, 1);
        $this->assertSame(['-0.03', '0.00', '-0.02'], array_map(static fn (Money $m): string => $m->amount(), $negative));
    }

    public function test_allocation_rejects_invalid_ratios(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('10', 'EUR')->allocate(0, 0);
    }

    public function test_comparison_helpers(): void
    {
        $ten = Money::of('10', 'EUR');
        $five = Money::of('5', 'EUR');

        $this->assertSame(1, $ten->compareTo($five));
        $this->assertSame(-1, $five->compareTo($ten));
        $this->assertTrue($ten->minus($five)->equals($five));
        $this->assertTrue($five->negated()->isNegative());
        $this->assertTrue($five->negated()->absolute()->equals($five));
        $this->assertTrue(Money::zero('EUR')->isZero());
        $this->assertTrue($ten->isPositive());
        $this->assertSame('10.00 EUR', (string) $ten);
    }
}
