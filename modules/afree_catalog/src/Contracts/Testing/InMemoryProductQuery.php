<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;

/** Faux de ProductQuery, à utiliser dans les tests des autres modules. */
final class InMemoryProductQuery implements ProductQuery
{
    /** @var array<string, ProductSummary> */
    private array $productsById = [];

    public function addProduct(ProductSummary $product): self
    {
        $this->productsById[$product->id] = $product;

        return $this;
    }

    public function getById(string $productId): ProductSummary
    {
        return $this->productsById[$productId] ?? throw ProductNotFound::withId($productId);
    }

    public function findBySku(string $sku): ?ProductSummary
    {
        foreach ($this->productsById as $product) {
            if ($product->sku === $sku) {
                return $product;
            }
        }

        return null;
    }

    public function exists(string $productId): bool
    {
        return isset($this->productsById[$productId]);
    }

    public function getByIds(array $productIds): array
    {
        $foundProducts = [];
        foreach ($productIds as $productId) {
            if (isset($this->productsById[$productId])) {
                $foundProducts[] = $this->productsById[$productId];
            }
        }

        return $foundProducts;
    }

    public function search(?string $term, int $limit = 25): array
    {
        $matchingProducts = array_filter(
            $this->productsById,
            static fn (ProductSummary $product): bool => $term === null
                || $term === ''
                || stripos($product->sku, $term) !== false
                || stripos($product->name, $term) !== false,
        );
        usort($matchingProducts, static fn (ProductSummary $first, ProductSummary $second): int => strcmp($first->name, $second->name));

        return array_slice($matchingProducts, 0, max(1, $limit));
    }
}
