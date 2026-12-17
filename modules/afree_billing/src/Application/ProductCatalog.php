<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Domain\BillingInvalid;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;

/**
 * Reads products through the public contract of afree_catalog: the billing
 * module never reads the catalog's tables. Only an active product can be
 * ordered; the order line keeps a snapshot of its SKU, name and unit.
 */
final class ProductCatalog
{
    public function __construct(private readonly ProductQuery $products) {}

    /** @throws BillingInvalid */
    public function assertOrderable(string $productId): ProductSummary
    {
        $productId = trim($productId);

        if ($productId === '') {
            throw BillingInvalid::missingProduct();
        }

        try {
            $product = $this->products->getById($productId);
        } catch (ProductNotFound) {
            throw BillingInvalid::unknownProduct($productId);
        }

        if ($product->status !== ProductSummary::STATUS_ACTIVE) {
            throw BillingInvalid::archivedProduct($productId);
        }

        return $product;
    }

    /** True when the product is a storable product of the catalog (enters the stock). */
    public function isStorable(string $productId): bool
    {
        try {
            return $this->products->getById($productId)->isStorable();
        } catch (ProductNotFound) {
            return false;
        }
    }

    /**
     * Active products of the catalog, for the web selection lists.
     *
     * @return list<ProductSummary>
     */
    public function orderable(?string $term = null, int $limit = 100): array
    {
        $products = [];

        foreach ($this->products->search($term, $limit) as $product) {
            if ($product->status === ProductSummary::STATUS_ACTIVE) {
                $products[] = $product;
            }
        }

        return $products;
    }
}
