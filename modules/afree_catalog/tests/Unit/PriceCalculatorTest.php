<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Unit;

use Afree\Base\Contracts\Money\Money;
use Afree\Catalog\Domain\PriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    private const string CURRENCY = 'XAF';

    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new PriceCalculator();
    }

    private function money(string $amount): Money
    {
        return Money::of($amount, self::CURRENCY);
    }

    public function test_riz_25_nominal_case(): void
    {
        $net = $this->money('150.00');

        $tax = $this->calculator->taxAmount($net, '19.2500');
        $gross = $this->calculator->priceIncludingTax($net, '19.2500');

        // 150.00 x 19.25 % = 28.875 -> 28.88 (half up)
        $this->assertSame('28.88', $tax->amount());
        $this->assertSame('178.88', $gross->amount());
    }

    #[DataProvider('discountCases')]
    public function test_price_after_discount(string $price, string $percent, string $expected): void
    {
        $result = $this->calculator->priceAfterDiscount($this->money($price), $percent);

        $this->assertSame($expected, $result->amount());
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function discountCases(): iterable
    {
        yield 'ten percent' => ['150.00', '10', '135.00'];
        yield 'zero percent keeps the price' => ['150.00', '0', '150.00'];
        yield 'hundred percent gives zero' => ['150.00', '100', '0.00'];
        yield 'decimal percentage' => ['100.00', '33.33', '66.67'];
        yield 'exact half cent rounds up' => ['0.99', '50', '0.50'];
        yield 'twelve and a half percent' => ['10.00', '12.5', '8.75'];
    }

    #[DataProvider('taxCases')]
    public function test_tax_and_gross_price(string $net, string $rate, string $tax, string $gross): void
    {
        $amount = $this->money($net);

        $this->assertSame($tax, $this->calculator->taxAmount($amount, $rate)->amount());
        $this->assertSame($gross, $this->calculator->priceIncludingTax($amount, $rate)->amount());
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function taxCases(): iterable
    {
        yield 'zero rate' => ['150.00', '0', '0.00', '150.00'];
        yield 'twenty percent' => ['100.00', '20', '20.00', '120.00'];
        yield 'zero amount' => ['0.00', '19.2500', '0.00', '0.00'];
        yield 'tiny amount rounds up' => ['0.10', '19.2500', '0.02', '0.12'];
        yield 'tiny amount rounds down' => ['0.01', '19.2500', '0.00', '0.01'];
    }

    public function test_gross_price_is_always_net_plus_tax(): void
    {
        foreach (['0.01', '9.99', '150.00', '12345.67'] as $price) {
            foreach (['0', '5.5', '19.2500'] as $rate) {
                $net = $this->money($price);

                $this->assertTrue(
                    $this->calculator->priceIncludingTax($net, $rate)->equals(
                        $net->plus($this->calculator->taxAmount($net, $rate)),
                    ),
                    "Incoherent result for {$price} at {$rate} %",
                );
            }
        }
    }

    public function test_currency_is_preserved_and_input_is_not_mutated(): void
    {
        $net = $this->money('150.00');

        $discounted = $this->calculator->priceAfterDiscount($net, '10');
        $gross = $this->calculator->priceIncludingTax($net, '19.2500');

        $this->assertSame(self::CURRENCY, $discounted->currency());
        $this->assertSame(self::CURRENCY, $gross->currency());
        $this->assertSame('150.00', $net->amount());
    }

    public function test_discount_then_tax_matches_the_expected_chain(): void
    {
        $discounted = $this->calculator->priceAfterDiscount($this->money('150.00'), '10');

        // 135.00 + 19.25 % (25.9875 -> 25.99) = 160.99
        $this->assertSame('160.99', $this->calculator->priceIncludingTax($discounted, '19.2500')->amount());
    }
}