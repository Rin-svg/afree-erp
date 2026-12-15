<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;
use PHPUnit\Framework\TestCase;

/**
 * Règles que toute implémentation de ProductQuery doit respecter.
 * Le faux en mémoire hérite de cette classe ; l'implémentation Eloquent devra en hériter aussi.
 */
abstract class ProductQueryContractTestCase extends TestCase
{
    abstract protected function createProductQueryContaining(ProductSummary ...$products): ProductQuery;

    protected function makeProduct(string $productId, string $sku, string $name): ProductSummary
    {
        return new ProductSummary(
            id: $productId,
            sku: $sku,
            name: $name,
            type: ProductSummary::TYPE_STORABLE,
            status: ProductSummary::STATUS_ACTIVE,
            categoryId: null,
            unitId: 'unit-bag',
            taxRateId: 'tax-standard',
            salePrice: '30.00',
            costPrice: '22.00',
            currency: 'XAF',
        );
    }

    public function test_get_by_id_returns_the_product(): void
    {
        $productQuery = $this->createProductQueryContaining($this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'));

        $this->assertSame('RIZ-25', $productQuery->getById('product-1')->sku);
    }

    public function test_get_by_id_throws_when_the_product_does_not_exist(): void
    {
        $productQuery = $this->createProductQueryContaining();

        $this->expectException(ProductNotFound::class);
        $productQuery->getById('missing-product');
    }

    public function test_find_by_sku_returns_null_when_unknown(): void
    {
        $productQuery = $this->createProductQueryContaining($this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'));

        $this->assertSame('product-1', $productQuery->findBySku('RIZ-25')?->id);
        $this->assertNull($productQuery->findBySku('UNKNOWN'));
    }

    public function test_exists_tells_if_a_product_reference_is_valid(): void
    {
        $productQuery = $this->createProductQueryContaining($this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'));

        $this->assertTrue($productQuery->exists('product-1'));
        $this->assertFalse($productQuery->exists('missing-product'));
    }

    public function test_get_by_ids_ignores_unknown_ids(): void
    {
        $productQuery = $this->createProductQueryContaining(
            $this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'),
            $this->makeProduct('product-2', 'HUILE-1', 'Huile 1 L'),
        );

        $foundProducts = $productQuery->getByIds(['product-1', 'missing-product', 'product-2']);

        $this->assertCount(2, $foundProducts);
    }

    public function test_search_ignores_case_and_looks_in_sku_and_name(): void
    {
        $productQuery = $this->createProductQueryContaining(
            $this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'),
            $this->makeProduct('product-2', 'HUILE-1', 'Huile 1 L'),
        );

        $this->assertCount(1, $productQuery->search('riz'));
        $this->assertCount(1, $productQuery->search('huile'));
        $this->assertCount(2, $productQuery->search(null));
    }

    public function test_search_respects_the_limit(): void
    {
        $productQuery = $this->createProductQueryContaining(
            $this->makeProduct('product-1', 'RIZ-25', 'Riz 25 kg'),
            $this->makeProduct('product-2', 'RIZ-50', 'Riz 50 kg'),
        );

        $this->assertCount(1, $productQuery->search('riz', 1));
    }
}
