<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: an opportunity was lost.
 * Other modules subscribe to "crm.opportunity_lost.v1".
 */
final readonly class OpportunityLost implements IntegrationEvent
{
    public function __construct(
        public string $opportunityId,
        public string $reason,
    ) {}

    public static function eventName(): string
    {
        return 'crm.opportunity_lost';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'opportunity_id' => $this->opportunityId,
            'reason' => $this->reason,
        ];
    }
}
