<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Sales\Domain\SalesInvalid;

/**
 * Reads products through the public contract of afree_catalog: the sales
 * module never reads the catalog's tables. Only an active product can be
 * sold; each line keeps a snapshot of its SKU, name, unit and type.
 */
final class ProductCatalog
{
    public function __construct(private readonly ProductQuery $products) {}

    /** @throws SalesInvalid */
    public function assertSellable(string $productId): ProductSummary
    {
        $productId = trim($productId);

        if ($productId === '') {
            throw SalesInvalid::missingProduct();
        }

        try {
            $product = $this->products->getById($productId);
        } catch (ProductNotFound) {
            throw SalesInvalid::unknownProduct($productId);
        }

        if (! $product->isSellable()) {
            throw SalesInvalid::archivedProduct($productId);
        }

        return $product;
    }
}
