<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListBillingOrders
{
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = BillingOrder::query();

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
