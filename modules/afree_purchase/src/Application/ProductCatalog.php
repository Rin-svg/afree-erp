<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Purchase\Domain\PurchaseInvalid;

/**
 * Reads products through the public contract of afree_catalog: the purchase
 * module never reads the catalog's tables. Only an active product can be
 * ordered; the order line keeps a snapshot of its SKU, name and unit.
 */
final class ProductCatalog
{
    public function __construct(private readonly ProductQuery $products) {}

    /** @throws PurchaseInvalid */
    public function assertOrderable(string $productId): ProductSummary
    {
        $productId = trim($productId);

        if ($productId === '') {
            throw PurchaseInvalid::missingProduct();
        }

        try {
            $product = $this->products->getById($productId);
        } catch (ProductNotFound) {
            throw PurchaseInvalid::unknownProduct($productId);
        }

        if ($product->status !== ProductSummary::STATUS_ACTIVE) {
            throw PurchaseInvalid::archivedProduct($productId);
        }

        return $product;
    }
}
