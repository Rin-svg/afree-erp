<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Infrastructure\Opportunity;

/** Reads one opportunity of the current organization. */
final class GetOpportunity
{
    public function __construct(private readonly CrmRecords $records) {}

    public function __invoke(string $opportunityId): Opportunity
    {
        return $this->records->opportunity($opportunityId);
    }
}
