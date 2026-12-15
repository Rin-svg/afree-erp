<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Domain\CrmNotFound;
use Afree\Crm\Infrastructure\Activity;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;

/**
 * Loads the module's records in the current organization (the models carry
 * the organization scope) and turns a miss into a business exception.
 */
final class CrmRecords
{
    public function lead(string $leadId, bool $lock = false): Lead
    {
        $query = Lead::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        /** @var Lead|null $lead */
        $lead = $query->find($leadId);

        return $lead ?? throw CrmNotFound::lead($leadId);
    }

    public function opportunity(string $opportunityId, bool $lock = false): Opportunity
    {
        $query = Opportunity::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        /** @var Opportunity|null $opportunity */
        $opportunity = $query->find($opportunityId);

        return $opportunity ?? throw CrmNotFound::opportunity($opportunityId);
    }

    public function activity(string $activityId): Activity
    {
        /** @var Activity|null $activity */
        $activity = Activity::query()->find($activityId);

        return $activity ?? throw CrmNotFound::activity($activityId);
    }
}
