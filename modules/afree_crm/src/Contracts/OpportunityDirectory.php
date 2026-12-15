<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts;

/**
 * Public contract of afree_crm: the sales module checks an opportunity
 * (for example before turning a won deal into a quotation) through this
 * interface instead of reading the module's tables. Lookups always run
 * inside the current organization.
 */
interface OpportunityDirectory
{
    public function exists(string $opportunityId): bool;

    /** Returns null when the opportunity does not exist in the current organization. */
    public function lookup(string $opportunityId): ?OpportunitySummary;
}
