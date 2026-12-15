<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Services\ProductQuery;

final class EloquentProductQuery implements ProductQuery
{
    public const int MAXIMUM_SEARCH_LIMIT = 100;

    public function getById(string $productId): ProductSummary
    {
        $product = Product::query()->find($productId);

        if (! $product instanceof Product) {
            throw ProductNotFound::withId($productId);
        }

        return $product->toSummary();
    }

    public function findBySku(string $sku): ?ProductSummary
    {
        return Product::query()->where('sku', $sku)->first()?->toSummary();
    }

    public function exists(string $productId): bool
    {
        return Product::query()->whereKey($productId)->exists();
    }

    public function getByIds(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $foundProducts = [];
        foreach (Product::query()->whereIn('id', $productIds)->orderBy('name')->get() as $product) {
            $foundProducts[] = $product->toSummary();
        }

        return $foundProducts;
    }

    public function search(?string $term, int $limit = 25): array
    {
        $query = Product::query();

        if ($term !== null && trim($term) !== '') {
            $escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($term)));
            $query->where(static function ($searchQuery) use ($escapedTerm): void {
                $searchQuery->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", ['%'.$escapedTerm.'%'])
                    ->orWhereRaw("LOWER(sku) LIKE ? ESCAPE '\\'", ['%'.$escapedTerm.'%']);
            });
        }

        $foundProducts = [];
        foreach ($query->orderBy('name')->orderBy('id')->limit(max(1, min($limit, self::MAXIMUM_SEARCH_LIMIT)))->get() as $product) {
            $foundProducts[] = $product->toSummary();
        }

        return $foundProducts;
    }
}
