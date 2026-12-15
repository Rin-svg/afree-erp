<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListInterventions
{
    /**
     * @param  array{q?: string|null, status?: InterventionStatus|null, per_page?: int}  $filters
     * @return LengthAwarePaginator<int, Intervention>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = Intervention::query();

        if (($filters['status'] ?? null) instanceof InterventionStatus) {
            $query->where('status', $filters['status']->value);
        }

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term));
            $query->whereRaw("LOWER(title) LIKE ? ESCAPE '\'", ['%'.$escaped.'%']);
        }

        return $query
            ->orderByRaw('scheduled_at IS NULL')
            ->orderBy('scheduled_at')
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 25);
    }
}
