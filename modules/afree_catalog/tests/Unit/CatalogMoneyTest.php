<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Unit;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Base\Contracts\Money\Rounding;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TypeError;

final class CatalogMoneyTest extends TestCase
{
    public function test_reference_scenario_gives_ht_tax_and_ttc(): void
    {
        $ht = Money::of('30.00', 'XAF')->multipliedBy('5.000');
        $tax = $ht->multipliedBy('0.1925');
        $ttc = $ht->plus($tax);

        $this->assertSame('150.00', $ht->amount());
        $this->assertSame('28.88', $tax->amount());
        $this->assertSame('178.88', $ttc->amount());
        $this->assertSame(17888, $ttc->minor());
    }

    public function test_reference_scenario_from_the_demo_catalog_price(): void
    {
        $fakes = CatalogFakes::withDemoData();
        $resolved = $fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000'),
        );

        $taxFactor = bcdiv($resolved->taxRate, '100', 4);
        $ht = Money::of($resolved->unitPrice, $resolved->currency)->multipliedBy('5.000');
        $tax = $ht->multipliedBy($taxFactor);

        $this->assertSame('0.1925', $taxFactor);
        $this->assertSame('150.00', $ht->amount());
        $this->assertSame('28.88', $tax->amount());
        $this->assertSame('178.88', $ht->plus($tax)->amount());
        $this->assertSame('XAF', $ht->currency());
    }

    public function test_demo_product_margin_is_exact(): void
    {
        $rice = CatalogFakes::withDemoData()->productQuery->getById(CatalogFakes::DEMO_PRODUCT_RICE_ID);

        $margin = Money::of($rice->salePrice, $rice->currency)->minus(Money::of($rice->costPrice, $rice->currency));

        $this->assertSame('8.00', $margin->amount());
        $this->assertTrue($margin->isPositive());
    }

    public function test_half_up_rounds_a_tie_away_from_zero(): void
    {
        $this->assertSame('0.03', Money::of('0.50', 'XAF')->multipliedBy('0.05')->amount());
        $this->assertSame('-0.03', Money::of('-0.50', 'XAF')->multipliedBy('0.05')->amount());
    }

    public function test_half_even_rounds_a_tie_to_the_even_cent(): void
    {
        $this->assertSame('0.02', Money::of('0.50', 'XAF')->multipliedBy('0.05', Rounding::HalfEven)->amount());
        $this->assertSame('0.04', Money::of('0.70', 'XAF')->multipliedBy('0.05', Rounding::HalfEven)->amount());
    }

    public function test_down_truncates_toward_zero_and_up_rounds_away(): void
    {
        $price = Money::of('0.50', 'XAF');

        $this->assertSame('0.02', $price->multipliedBy('0.05', Rounding::Down)->amount());
        $this->assertSame('0.03', $price->multipliedBy('0.05', Rounding::Up)->amount());
        $this->assertSame('-0.02', $price->negated()->multipliedBy('0.05', Rounding::Down)->amount());
        $this->assertSame('-0.03', $price->negated()->multipliedBy('0.05', Rounding::Up)->amount());
    }

    public function test_fractional_quantity_is_exact_when_possible(): void
    {
        $this->assertSame('75.00', Money::of('30.00', 'XAF')->multipliedBy('2.500')->amount());
    }

    public function test_extra_decimals_are_rounded_to_the_cent(): void
    {
        $this->assertSame('3.33', Money::of('10.00', 'XAF')->multipliedBy('0.3333')->amount());
        $this->assertSame('3.36', Money::of('10.00', 'XAF')->multipliedBy('0.3355')->amount());
    }

    public function test_amount_always_has_two_decimals(): void
    {
        $this->assertSame('30.00', Money::of(30, 'XAF')->amount());
        $this->assertSame('30.00', Money::of('30', 'XAF')->amount());
        $this->assertSame('1250.50', Money::of('1250.5', 'XAF')->amount());
        $this->assertSame('-1250.50', Money::of('-1250.50', 'XAF')->amount());
        $this->assertSame('0.05', Money::of('0.05', 'XAF')->amount());
        $this->assertSame('0.00', Money::zero('XAF')->amount());
        $this->assertSame(3000, Money::of('30.00', 'XAF')->minor());
    }

    public function test_floats_are_rejected(): void
    {
        $float = unserialize('d:30.5;');

        $this->expectException(TypeError::class);

        Money::of($float, 'XAF');
    }

    public function test_more_than_two_decimals_are_refused_without_rounding(): void
    {
        $this->assertSame('30.00', Money::of('30.001', 'XAF', Rounding::HalfUp)->amount());

        $this->expectException(MoneyException::class);

        Money::of('30.001', 'XAF');
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_are_refused(string $amount): void
    {
        $this->expectException(MoneyException::class);

        Money::of($amount, 'XAF');
    }

    /** @return array<string, array{string}> */
    public static function invalidAmounts(): array
    {
        return [
            'letters' => ['abc'],
            'comma' => ['1,5'],
            'empty' => [''],
            'exponent' => ['1e3'],
            'double sign' => ['--1'],
            'leading zero' => ['01.00'],
            'trailing dot' => ['1.'],
        ];
    }

    public function test_currency_is_normalized_to_upper_case(): void
    {
        $this->assertSame('XAF', Money::of('30.00', 'xaf')->currency());
        $this->assertSame('EUR', Money::of('30.00', ' eur ')->currency());
    }

    public function test_invalid_currency_is_refused(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('30.00', 'FCFA');
    }

    public function test_amounts_in_different_currencies_cannot_be_combined(): void
    {
        $this->expectException(MoneyException::class);

        Money::of('1.00', 'XAF')->plus(Money::of('1.00', 'EUR'));
    }

    public function test_amount_beyond_numeric_14_2_is_refused(): void
    {
        $this->assertSame(99_999_999_999_999, Money::of('999999999999.99', 'XAF')->minor());

        $this->expectException(MoneyException::class);

        Money::of('1000000000000.00', 'XAF');
    }

    public function test_tax_rounded_per_line_can_differ_from_the_tax_on_the_total(): void
    {
        $line = Money::of('1.00', 'XAF');

        $taxPerLine = Money::zero('XAF');
        for ($index = 0; $index < 3; $index++) {
            $taxPerLine = $taxPerLine->plus($line->multipliedBy('0.1925'));
        }
        $taxOnTotal = Money::of('3.00', 'XAF')->multipliedBy('0.1925');

        $this->assertSame('0.57', $taxPerLine->amount());
        $this->assertSame('0.58', $taxOnTotal->amount());
    }

    public function test_allocate_splits_without_losing_a_cent(): void
    {
        $shares = Money::of('100.00', 'XAF')->allocate(1, 1, 1);

        $this->assertSame(['33.34', '33.33', '33.33'], array_map(static fn (Money $share): string => $share->amount(), $shares));

        $sum = Money::zero('XAF');
        foreach ($shares as $share) {
            $sum = $sum->plus($share);
        }
        $this->assertSame('100.00', $sum->amount());

        $uneven = Money::of('0.05', 'XAF')->allocate(70, 30);
        $this->assertSame(['0.04', '0.01'], array_map(static fn (Money $share): string => $share->amount(), $uneven));
    }

    public function test_json_serialization_uses_decimal_strings(): void
    {
        $price = Money::of('30.00', 'XAF');

        $this->assertSame('{"amount":"30.00","currency":"XAF"}', json_encode($price));
        $this->assertSame('30.00 XAF', (string) $price);
    }
}
