<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Infrastructure\SalesOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Lists sales orders of the current organization, newest first, with filters. */
final class ListOrders
{
    /**
     * @param  array{status?: string|null, customer_id?: string|null, q?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, SalesOrder>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = SalesOrder::query()->orderByDesc('created_at')->orderByDesc('number');

        if (is_string($filters['status'] ?? null) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (is_string($filters['customer_id'] ?? null) && $filters['customer_id'] !== '') {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], strtolower(trim($filters['q'])));
            $pattern = '%'.$escaped.'%';
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(customer_name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $perPage = is_int($filters['per_page'] ?? null) ? $filters['per_page'] : 25;

        return $query->paginate(max(1, min($perPage, 100)));
    }
}
