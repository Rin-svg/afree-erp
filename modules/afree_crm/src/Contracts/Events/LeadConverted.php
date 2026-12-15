<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a lead became a customer (linked to a partner).
 * Other modules subscribe to "crm.lead_converted.v1".
 */
final readonly class LeadConverted implements IntegrationEvent
{
    public function __construct(
        public string $leadId,
        public string $partnerId,
        public ?string $opportunityId,
    ) {}

    public static function eventName(): string
    {
        return 'crm.lead_converted';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'lead_id' => $this->leadId,
            'partner_id' => $this->partnerId,
            'opportunity_id' => $this->opportunityId,
        ];
    }
}
