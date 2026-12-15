<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Infrastructure\Lead;

/** Reads one lead of the current organization. */
final class GetLead
{
    public function __construct(private readonly CrmRecords $records) {}

    public function __invoke(string $leadId): Lead
    {
        return $this->records->lead($leadId);
    }
}
