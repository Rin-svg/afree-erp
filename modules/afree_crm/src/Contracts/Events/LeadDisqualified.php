<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a lead was disqualified.
 * Other modules subscribe to "crm.lead_disqualified.v1".
 */
final readonly class LeadDisqualified implements IntegrationEvent
{
    public function __construct(
        public string $leadId,
        public string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'crm.lead_disqualified';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'lead_id' => $this->leadId,
            'reason' => $this->reason,
        ];
    }
}
