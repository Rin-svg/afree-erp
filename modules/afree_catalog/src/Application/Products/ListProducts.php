<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Catalog\Infrastructure\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the products of the current organization, sorted by name then id so
 * pages never shuffle between two requests.
 */
final class ListProducts
{
    /**
     * @param  array{q?: string|null, type?: string|null, status?: string|null, category_id?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $productQuery = Product::query()->with(['category', 'unit', 'taxRate']);

        $searchTerm = $filters['q'] ?? null;
        if ($searchTerm !== null && trim($searchTerm) !== '') {
            $escapedTerm = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($searchTerm)));
            $productQuery->where(static function ($searchQuery) use ($escapedTerm): void {
                $searchQuery->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", ['%'.$escapedTerm.'%'])
                    ->orWhereRaw("LOWER(sku) LIKE ? ESCAPE '\\'", ['%'.$escapedTerm.'%'])
                    ->orWhere('barcode', trim($escapedTerm));
            });
        }

        foreach (['type', 'status', 'category_id'] as $filterName) {
            $filterValue = $filters[$filterName] ?? null;
            if ($filterValue !== null && $filterValue !== '') {
                $productQuery->where($filterName, $filterValue);
            }
        }

        return $productQuery->orderBy('name')->orderBy('id')->paginate($filters['per_page'] ?? 25);
    }
}
