<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Partners\Infrastructure\Partner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the partners of the current organization. Order is stable
 * (name, then id) so pages never shuffle between two requests.
 */
final class ListPartners
{
    /**
     * @param  array{status?: string|null, q?: string|null, is_customer?: bool, is_supplier?: bool, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Partner>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = Partner::query();

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($filters['q']));
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '\'", ['%'.$escaped.'%']);
        }

        if (array_key_exists('is_customer', $filters)) {
            $query->where('is_customer', $filters['is_customer']);
        }

        if (array_key_exists('is_supplier', $filters)) {
            $query->where('is_supplier', $filters['is_supplier']);
        }

        return $query->orderBy('name')->orderBy('id')->paginate($filters['per_page'] ?? 50);
    }
}
