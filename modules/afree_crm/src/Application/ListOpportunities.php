<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Lists the opportunities of the current organization, most recent first.
 * The order is stable (creation date, then id) so pages never shuffle.
 */
final class ListOpportunities
{
    /**
     * @param  array{stage?: string|null, open?: bool|null, partner_id?: string|null, lead_id?: string|null, q?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Opportunity>
     */
    public function __invoke(array $filters): LengthAwarePaginator
    {
        $query = Opportunity::query();

        if (($filters['stage'] ?? null) !== null) {
            $query->where('stage', $filters['stage']);
        }

        if (($filters['open'] ?? null) === true) {
            $query->whereIn('stage', OpportunityStage::openValues());
        } elseif (($filters['open'] ?? null) === false) {
            $query->whereNotIn('stage', OpportunityStage::openValues());
        }

        foreach (['partner_id', 'lead_id'] as $reference) {
            if (($filters[$reference] ?? null) !== null) {
                $query->where($reference, $filters[$reference]);
            }
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($filters['q'])).'%';
            $query->whereRaw("LOWER(title) LIKE ? ESCAPE '\'", [$pattern]);
        }

        return $query->orderByDesc('created_at')->orderBy('id')->paginate($filters['per_page'] ?? 50);
    }
}
