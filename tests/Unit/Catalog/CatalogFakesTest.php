<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Catalog\Contracts\Testing\InMemoryProductHistory;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CatalogFakesTest extends TestCase
{
    public function test_price_falls_back_to_the_standard_product_price_with_its_tax_rate(): void
    {
        $catalogFakes = CatalogFakes::withDemoData();

        $resolvedPrice = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000'));

        $this->assertSame('30.00', $resolvedPrice->unitPrice);
        $this->assertSame('19.2500', $resolvedPrice->taxRate);
        $this->assertSame(ResolvedPrice::SOURCE_PRODUCT, $resolvedPrice->source);
    }

    public function test_price_uses_the_highest_quantity_tier_reached(): void
    {
        $catalogFakes = CatalogFakes::withDemoData();
        $catalogFakes->priceResolver
            ->addPriceListPrice('list-wholesale', CatalogFakes::DEMO_PRODUCT_RICE_ID, '10.000', '28.00', 'XAF')
            ->addPriceListPrice('list-wholesale', CatalogFakes::DEMO_PRODUCT_RICE_ID, '100.000', '25.00', 'XAF');

        $priceFor9Bags = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '9.000'));
        $priceFor50Bags = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '50.000'));
        $priceFor100Bags = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '100.000'));

        $this->assertSame('30.00', $priceFor9Bags->unitPrice);
        $this->assertSame('28.00', $priceFor50Bags->unitPrice);
        $this->assertSame('25.00', $priceFor100Bags->unitPrice);
        $this->assertSame('list-wholesale', $priceFor100Bags->priceListId);
    }

    public function test_customer_price_list_wins_over_generic_price_list(): void
    {
        $catalogFakes = CatalogFakes::withDemoData();
        $catalogFakes->priceResolver
            ->addPriceListPrice('list-generic', CatalogFakes::DEMO_PRODUCT_RICE_ID, '1.000', '29.00', 'XAF')
            ->addPriceListPrice('list-customer-ndiaye', CatalogFakes::DEMO_PRODUCT_RICE_ID, '1.000', '27.00', 'XAF', 'customer-ndiaye');

        $priceForNdiaye = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '1.000', 'customer-ndiaye'));
        $priceForOtherCustomer = $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '1.000', 'customer-other'));

        $this->assertSame('27.00', $priceForNdiaye->unitPrice);
        $this->assertSame('29.00', $priceForOtherCustomer->unitPrice);
    }

    public function test_an_archived_product_cannot_be_priced(): void
    {
        $catalogFakes = CatalogFakes::withDemoData();

        $this->expectException(ProductNotSellable::class);
        $catalogFakes->priceResolver->resolve(new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID, '1.000'));
    }

    public function test_an_unknown_product_cannot_be_priced(): void
    {
        $catalogFakes = CatalogFakes::withDemoData();

        $this->expectException(ProductNotFound::class);
        $catalogFakes->priceResolver->resolve(new PriceResolutionRequest('missing-product', '1.000'));
    }

    public function test_sale_price_at_a_date_is_the_last_price_set_before_that_date(): void
    {
        $productHistory = (new InMemoryProductHistory)
            ->addPriceChange(new PriceChangeSummary('product-1', null, '30.00', 'XAF', new DateTimeImmutable('2026-11-01'), null))
            ->addPriceChange(new PriceChangeSummary('product-1', '30.00', '32.00', 'XAF', new DateTimeImmutable('2026-11-20'), null));

        $this->assertNull($productHistory->salePriceAt('product-1', new DateTimeImmutable('2026-10-15')));
        $this->assertSame('30.00', $productHistory->salePriceAt('product-1', new DateTimeImmutable('2026-11-10')));
        $this->assertSame('32.00', $productHistory->salePriceAt('product-1', new DateTimeImmutable('2026-12-01')));
    }
}
