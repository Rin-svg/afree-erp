<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Contract;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\TestCase;

final class ProductQueryFakeTest extends TestCase
{
    private const UNKNOWN_ID = '01900000-0000-7000-8000-000000009999';

    private CatalogFakes $fakes;

    protected function setUp(): void
    {
        $this->fakes = CatalogFakes::withDemoData();
    }

    public function test_get_by_id_returns_the_demo_rice_product(): void
    {
        $product = $this->fakes->productQuery->getById(CatalogFakes::DEMO_PRODUCT_RICE_ID);

        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $product->id);
        $this->assertSame('RIZ-25', $product->sku);
        $this->assertSame('Riz 25 kg', $product->name);
        $this->assertSame(ProductSummary::TYPE_STORABLE, $product->type);
        $this->assertSame(ProductSummary::STATUS_ACTIVE, $product->status);
        $this->assertSame(CatalogFakes::DEMO_UNIT_BAG_ID, $product->unitId);
        $this->assertSame(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID, $product->taxRateId);
        $this->assertSame('30.00', $product->salePrice);
        $this->assertSame('22.00', $product->costPrice);
        $this->assertSame('XAF', $product->currency);
        $this->assertTrue($product->isSellable());
        $this->assertTrue($product->isStorable());
    }

    public function test_get_by_id_throws_for_an_unknown_product(): void
    {
        try {
            $this->fakes->productQuery->getById(self::UNKNOWN_ID);
            $this->fail('ProductNotFound attendue');
        } catch (ProductNotFound $e) {
            $this->assertStringContainsString(self::UNKNOWN_ID, $e->getMessage());
            $this->assertSame(404, $e->problemStatus());
            $this->assertSame('catalog-product-not-found', $e->problemType());
        }
    }

    public function test_find_by_sku_returns_the_product(): void
    {
        $product = $this->fakes->productQuery->findBySku('RIZ-25');

        $this->assertNotNull($product);
        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $product->id);
    }

    public function test_find_by_sku_returns_null_for_an_unknown_sku(): void
    {
        $this->assertNull($this->fakes->productQuery->findBySku('INCONNU-99'));
    }

    public function test_exists_is_true_for_known_products_including_archived(): void
    {
        $this->assertTrue($this->fakes->productQuery->exists(CatalogFakes::DEMO_PRODUCT_RICE_ID));
        $this->assertTrue($this->fakes->productQuery->exists(CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID));
    }

    public function test_exists_is_false_for_an_unknown_product(): void
    {
        $this->assertFalse($this->fakes->productQuery->exists(self::UNKNOWN_ID));
    }

    public function test_get_by_ids_ignores_unknown_ids(): void
    {
        $products = $this->fakes->productQuery->getByIds([
            CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID,
            self::UNKNOWN_ID,
            CatalogFakes::DEMO_PRODUCT_RICE_ID,
        ]);

        $this->assertEqualsCanonicalizing(
            [CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, CatalogFakes::DEMO_PRODUCT_RICE_ID],
            $this->ids($products),
        );
    }

    public function test_get_by_ids_with_no_ids_returns_an_empty_list(): void
    {
        $this->assertSame([], $this->fakes->productQuery->getByIds([]));
    }

    public function test_search_is_case_insensitive_on_sku(): void
    {
        $products = $this->fakes->productQuery->search('riz-25');

        $this->assertSame([CatalogFakes::DEMO_PRODUCT_RICE_ID], $this->ids($products));
    }

    public function test_search_matches_the_name(): void
    {
        $products = $this->fakes->productQuery->search('LIVRAISON');

        $this->assertSame([CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID], $this->ids($products));
    }

    public function test_search_without_term_returns_all_products(): void
    {
        $this->assertCount(3, $this->fakes->productQuery->search(null));
        $this->assertCount(3, $this->fakes->productQuery->search(''));
    }

    public function test_search_respects_the_limit(): void
    {
        $this->assertCount(2, $this->fakes->productQuery->search(null, 2));
    }

    public function test_search_without_match_returns_an_empty_list(): void
    {
        $this->assertSame([], $this->fakes->productQuery->search('zzz-introuvable'));
    }

    public function test_archived_product_is_readable_but_not_sellable(): void
    {
        $product = $this->fakes->productQuery->getById(CatalogFakes::DEMO_PRODUCT_ARCHIVED_ID);

        $this->assertSame(ProductSummary::STATUS_ARCHIVED, $product->status);
        $this->assertFalse($product->isSellable());
    }

    public function test_service_product_is_not_storable(): void
    {
        $product = $this->fakes->productQuery->getById(CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID);

        $this->assertSame(ProductSummary::TYPE_SERVICE, $product->type);
        $this->assertFalse($product->isStorable());
        $this->assertTrue($product->isSellable());
    }

    /**
     * @param  list<ProductSummary>  $products
     * @return list<string>
     */
    private function ids(array $products): array
    {
        return array_map(static fn (ProductSummary $product): string => $product->id, $products);
    }
}
