<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Infrastructure\Activity;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the activities of one lead or one opportunity: pending ones first
 * (closest due date first), then the history, most recent first.
 */
final class ListActivities
{
    public function __construct(private readonly CrmRecords $records) {}

    /** @return Collection<int, Activity> */
    public function forLead(string $leadId): Collection
    {
        $this->records->lead($leadId);

        return $this->sorted(Activity::query()->where('lead_id', $leadId)->get());
    }

    /** @return Collection<int, Activity> */
    public function forOpportunity(string $opportunityId): Collection
    {
        $this->records->opportunity($opportunityId);

        return $this->sorted(Activity::query()->where('opportunity_id', $opportunityId)->get());
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @return Collection<int, Activity>
     */
    private function sorted(Collection $activities): Collection
    {
        $pending = $activities->whereNull('completed_at')
            ->sortBy(static fn (Activity $activity): string => ($activity->due_at?->format('YmdHis') ?? '99999999999999').$activity->id);
        $done = $activities->whereNotNull('completed_at')
            ->sortByDesc(static fn (Activity $activity): string => ($activity->completed_at?->format('YmdHis') ?? '').$activity->id);

        return $pending->concat($done)->values();
    }
}
