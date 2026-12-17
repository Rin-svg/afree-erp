<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Inventory\Domain\Quantity;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Stock quantities are computed in thousandths, never with floats.
 */
final class InventoryQuantityTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function formats(): iterable
    {
        yield 'integer' => ['12', '12.000'];
        yield 'one decimal' => ['12.5', '12.500'];
        yield 'three decimals' => ['0.125', '0.125'];
        yield 'negative' => ['-0.25', '-0.250'];
        yield 'zero' => ['0', '0.000'];
    }

    #[DataProvider('formats')]
    public function test_quantities_are_normalized_to_three_decimals(string $input, string $expected): void
    {
        $this->assertSame($expected, Quantity::of($input)->format());
    }

    public function test_a_difference_is_exact_and_signed(): void
    {
        $this->assertSame('-2.000', Quantity::of('8')->minus(Quantity::of('10'))->format());
        $this->assertSame('0.300', Quantity::of('0.3')->minus(Quantity::of('0'))->format());
        // 0.1 + 0.2 would not be 0.3 with floats; here it is exact.
        $this->assertTrue(Quantity::of('0.3')->minus(Quantity::of('0.1'))->minus(Quantity::of('0.2'))->isZero());
    }

    public function test_an_invalid_quantity_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Quantity::of('1.2345');
    }

    public function test_quantities_are_added_without_rounding(): void
    {
        $this->assertSame('12.501', Quantity::of('12.5')->plus(Quantity::of('0.001'))->format());
        $this->assertSame('-1.000', Quantity::of('2')->plus(Quantity::of('-3'))->format());
    }
}
