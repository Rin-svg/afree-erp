<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Contract;

use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\TestCase;

final class PriceResolverFakeTest extends TestCase
{
    private const CUSTOMER_A = '01900000-0000-7000-8000-000000000401';

    private const CUSTOMER_B = '01900000-0000-7000-8000-000000000402';

    private const LIST_GENERIC = '01900000-0000-7000-8000-000000000501';

    private const LIST_CUSTOMER_A = '01900000-0000-7000-8000-000000000502';

    private CatalogFakes $fakes;

    protected function setUp(): void
    {
        $this->fakes = CatalogFakes::withDemoData();
    }

    public function test_standard_price_is_used_when_no_price_list_applies(): void
    {
        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000'),
        );

        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $resolved->productId);
        $this->assertSame('30.00', $resolved->unitPrice);
        $this->assertSame('XAF', $resolved->currency);
        $this->assertSame('19.2500', $resolved->taxRate);
        $this->assertSame(ResolvedPrice::SOURCE_PRODUCT, $resolved->source);
        $this->assertNull($resolved->priceListId);
        $this->assertFalse($resolved->comesFromPriceList());
    }

    public function test_customer_price_list_wins_over_generic_list_and_standard_price(): void
    {
        $this->addRicePrices();

        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000', self::CUSTOMER_A),
        );

        $this->assertSame('25.00', $resolved->unitPrice);
        $this->assertSame(ResolvedPrice::SOURCE_PRICE_LIST, $resolved->source);
        $this->assertSame(self::LIST_CUSTOMER_A, $resolved->priceListId);
        $this->assertTrue($resolved->comesFromPriceList());
    }

    public function test_generic_list_is_used_for_a_customer_without_own_list(): void
    {
        $this->addRicePrices();

        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000', self::CUSTOMER_B),
        );

        $this->assertSame('28.00', $resolved->unitPrice);
        $this->assertSame(self::LIST_GENERIC, $resolved->priceListId);
    }

    public function test_highest_reached_quantity_tier_is_selected(): void
    {
        $this->addRicePrices();

        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '10.000', self::CUSTOMER_B),
        );

        $this->assertSame('26.00', $resolved->unitPrice);
    }

    public function test_quantity_below_every_tier_falls_back_to_standard_price(): void
    {
        $this->addRicePrices();

        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '0.500', self::CUSTOMER_B),
        );

        $this->assertSame('30.00', $resolved->unitPrice);
        $this->assertSame(ResolvedPrice::SOURCE_PRODUCT, $resolved->source);
    }

    public function test_price_list_in_another_currency_is_ignored(): void
    {
        $this->fakes->priceResolver->addPriceListPrice(
            self::LIST_GENERIC,
            CatalogFakes::DEMO_PRODUCT_RICE_ID,
            '1.000',
            '20.00',
            'EUR',
        );

        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000'),
        );

        $this->assertSame('30.00', $resolved->unitPrice);
        $this->assertSame('XAF', $resolved->currency);
    }

    public function test_archived_product_is_not_sellable(): void
    {
        $this->expectException(ProductNotSellable::class);

        $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID, '1.000'),
        );
    }

    private function addRicePrices(): void
    {
        $resolver = $this->fakes->priceResolver;
        $rice = CatalogFakes::DEMO_PRODUCT_RICE_ID;

        $resolver->addPriceListPrice(self::LIST_GENERIC, $rice, '1.000', '28.00', 'XAF');
        $resolver->addPriceListPrice(self::LIST_GENERIC, $rice, '10.000', '26.00', 'XAF');
        $resolver->addPriceListPrice(self::LIST_CUSTOMER_A, $rice, '1.000', '25.00', 'XAF', self::CUSTOMER_A);
    }
}
