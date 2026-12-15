<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Infrastructure\Lead;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the leads of the current organization, most recent first. The order
 * is stable (creation date, then id) so pages never shuffle.
 */
final class ListLeads
{
    /**
     * @param  array{status?: string|null, source?: string|null, q?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Lead>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = Lead::query();

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['source'] ?? null) !== null) {
            $query->where('source', $filters['source']);
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($filters['q'])).'%';
            $query->where(static function ($search) use ($pattern): void {
                $search->whereRaw("LOWER(name) LIKE ? ESCAPE '\'", [$pattern])
                    ->orWhereRaw("LOWER(company_name) LIKE ? ESCAPE '\'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\'", [$pattern]);
            });
        }

        return $query->orderByDesc('created_at')->orderBy('id')->paginate($filters['per_page'] ?? 50);
    }
}
