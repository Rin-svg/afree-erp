<?php

declare(strict_types=1);

namespace Afree\Crm;

use Afree\Crm\Contracts\OpportunityDirectory;
use Afree\Crm\Contracts\OpportunitySummary;
use Afree\Crm\Infrastructure\Opportunity;

/** Implementation of the public contract, registered through the manifest. */
final class OpportunityDirectoryLookup implements OpportunityDirectory
{
    public function exists(string $opportunityId): bool
    {
        return Opportunity::query()->whereKey($opportunityId)->exists();
    }

    public function lookup(string $opportunityId): ?OpportunitySummary
    {
        /** @var Opportunity|null $opportunity */
        $opportunity = Opportunity::query()->find($opportunityId);

        if ($opportunity === null) {
            return null;
        }

        return new OpportunitySummary(
            $opportunity->id,
            $opportunity->title,
            $opportunity->partner_id,
            $opportunity->stage,
            $opportunity->money(),
            $opportunity->probability,
        );
    }
}
