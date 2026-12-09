<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Afree\Catalog\Contracts\Dto\UnitSummary;
use Afree\Catalog\Contracts\Services\PriceResolver;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Catalog\Contracts\Services\TaxRateQuery;
use Afree\Catalog\Contracts\Services\UnitQuery;
use Illuminate\Contracts\Container\Container;

/**
 * Point d'entrée unique des faux du catalogue pour les autres groupes.
 *
 * Exemple dans un test de afree_sales :
 *     $catalogFakes = CatalogFakes::withDemoData();
 *     $catalogFakes->registerInContainer($this->app);
 */
final class CatalogFakes
{
    public const DEMO_UNIT_BAG_ID = '01900000-0000-7000-8000-000000000101';

    public const DEMO_TAX_RATE_STANDARD_ID = '01900000-0000-7000-8000-000000000201';

    public const DEMO_TAX_RATE_EXEMPT_ID = '01900000-0000-7000-8000-000000000202';

    public const DEMO_PRODUCT_RICE_ID = '01900000-0000-7000-8000-000000000301';

    public const DEMO_PRODUCT_DELIVERY_SERVICE_ID = '01900000-0000-7000-8000-000000000302';

    public const DEMO_PRODUCT_ARCHIVED_ID = '01900000-0000-7000-8000-000000000303';

    public readonly InMemoryProductQuery $productQuery;

    public readonly InMemoryTaxRateQuery $taxRateQuery;

    public readonly InMemoryUnitQuery $unitQuery;

    public readonly InMemoryPriceResolver $priceResolver;

    public readonly InMemoryProductHistory $productHistory;

    public function __construct()
    {
        $this->productQuery = new InMemoryProductQuery;
        $this->taxRateQuery = new InMemoryTaxRateQuery;
        $this->unitQuery = new InMemoryUnitQuery;
        $this->priceResolver = new InMemoryPriceResolver($this->productQuery, $this->taxRateQuery);
        $this->productHistory = new InMemoryProductHistory;
    }

    /** Données du scénario de bout en bout du cahier des charges (§ 12.3) : RIZ-25 à 30,00 XAF HT, TVA 19,25 %. */
    public static function withDemoData(): self
    {
        $catalogFakes = new self;

        $catalogFakes->unitQuery->addUnit(new UnitSummary(self::DEMO_UNIT_BAG_ID, 'BAG', 'Sac', 'sac', 0));

        $catalogFakes->taxRateQuery
            ->addTaxRate(new TaxRateSummary(self::DEMO_TAX_RATE_STANDARD_ID, 'TVA1925', 'TVA 19,25 %', '19.2500', true))
            ->addTaxRate(new TaxRateSummary(self::DEMO_TAX_RATE_EXEMPT_ID, 'TVA0', 'Exonéré', '0.0000', false));

        $catalogFakes->productQuery
            ->addProduct(new ProductSummary(
                id: self::DEMO_PRODUCT_RICE_ID,
                sku: 'RIZ-25',
                name: 'Riz 25 kg',
                type: ProductSummary::TYPE_STORABLE,
                status: ProductSummary::STATUS_ACTIVE,
                categoryId: null,
                unitId: self::DEMO_UNIT_BAG_ID,
                taxRateId: self::DEMO_TAX_RATE_STANDARD_ID,
                salePrice: '30.00',
                costPrice: '22.00',
                currency: 'XAF',
            ))
            ->addProduct(new ProductSummary(
                id: self::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
                sku: 'SRV-LIVRAISON',
                name: 'Livraison',
                type: ProductSummary::TYPE_SERVICE,
                status: ProductSummary::STATUS_ACTIVE,
                categoryId: null,
                unitId: self::DEMO_UNIT_BAG_ID,
                taxRateId: self::DEMO_TAX_RATE_STANDARD_ID,
                salePrice: '5.00',
                costPrice: '0.00',
                currency: 'XAF',
            ))
            ->addProduct(new ProductSummary(
                id: self::DEMO_PRODUCT_ARCHIVED_ID,
                sku: 'OLD-01',
                name: 'Ancien produit',
                type: ProductSummary::TYPE_STORABLE,
                status: ProductSummary::STATUS_ARCHIVED,
                categoryId: null,
                unitId: self::DEMO_UNIT_BAG_ID,
                taxRateId: self::DEMO_TAX_RATE_STANDARD_ID,
                salePrice: '10.00',
                costPrice: '8.00',
                currency: 'XAF',
            ));

        return $catalogFakes;
    }

    public function registerInContainer(Container $container): void
    {
        $container->instance(ProductQuery::class, $this->productQuery);
        $container->instance(TaxRateQuery::class, $this->taxRateQuery);
        $container->instance(UnitQuery::class, $this->unitQuery);
        $container->instance(PriceResolver::class, $this->priceResolver);
        $container->instance(ProductHistoryQuery::class, $this->productHistory);
        $container->instance(ProductPriceHistoryQuery::class, $this->productHistory);
    }
}
