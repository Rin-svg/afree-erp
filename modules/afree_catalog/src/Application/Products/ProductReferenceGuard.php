<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\Category;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;

/**
 * Checks the references of a product (unit, VAT, category, parent product,
 * SKU) inside the current organization. Shared by creation, update and import.
 */
final class ProductReferenceGuard
{
    public function ensureSkuIsFree(string $sku, ?string $exceptProductId = null): void
    {
        $skuQuery = Product::query()->where('sku', $sku);

        if ($exceptProductId !== null) {
            $skuQuery->whereKeyNot($exceptProductId);
        }

        if ($skuQuery->exists()) {
            throw CatalogInvalid::duplicateSku($sku);
        }
    }

    public function ensureUnitExists(string $unitId): void
    {
        if (! Unit::query()->whereKey($unitId)->exists()) {
            throw CatalogInvalid::unknownUnit();
        }
    }

    public function ensureTaxRateExists(string $taxRateId): void
    {
        if (! TaxRate::query()->whereKey($taxRateId)->exists()) {
            throw CatalogInvalid::unknownTaxRate();
        }
    }

    public function ensureCategoryExists(?string $categoryId): void
    {
        if ($categoryId !== null && ! Category::query()->whereKey($categoryId)->exists()) {
            throw CatalogInvalid::unknownCategory();
        }
    }

    public function ensureParentCanHaveVariants(?string $parentProductId, ?string $productId = null): void
    {
        if ($parentProductId === null) {
            return;
        }

        $parentProduct = Product::query()->find($parentProductId);

        if (! $parentProduct instanceof Product || $parentProduct->id === $productId) {
            throw CatalogInvalid::unknownParentProduct();
        }

        if ($parentProduct->parent_product_id !== null) {
            throw CatalogInvalid::variantOfVariant();
        }

        if ($productId !== null && Product::query()->where('parent_product_id', $productId)->exists()) {
            throw CatalogInvalid::variantOfVariant();
        }
    }
}
