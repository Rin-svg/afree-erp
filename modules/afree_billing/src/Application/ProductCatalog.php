<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Afree\Billing\Domain\BillingInvalid;

final class ProductCatalog
{
    public function __construct(private readonly ProductQuery $products) {}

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
}
