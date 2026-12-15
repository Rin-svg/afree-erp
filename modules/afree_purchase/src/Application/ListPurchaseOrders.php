<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the purchase orders of the current organization, most recent first.
 * The order is stable (creation date, then id) so pages never shuffle.
 */
final class ListPurchaseOrders
{
    /**
     * @param  array{status?: string|null, supplier_id?: string|null, q?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, PurchaseOrder>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = PurchaseOrder::query();

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['supplier_id'] ?? null) !== null) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
            $query->whereRaw(
                "(LOWER(number) LIKE ? ESCAPE '!' OR LOWER(COALESCE(notes, '')) LIKE ? ESCAPE '!')",
                [$pattern, $pattern],
            );
        }

        return $query->orderByDesc('created_at')->orderBy('id')->paginate($filters['per_page'] ?? 50);
    }
}
