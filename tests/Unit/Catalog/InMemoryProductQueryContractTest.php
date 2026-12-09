<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Catalog\Contracts\Testing\InMemoryProductQuery;

final class InMemoryProductQueryContractTest extends ProductQueryContractTestCase
{
    protected function createProductQueryContaining(ProductSummary ...$products): ProductQuery
    {
        $productQuery = new InMemoryProductQuery;
        foreach ($products as $product) {
            $productQuery->addProduct($product);
        }

        return $productQuery;
    }
}
