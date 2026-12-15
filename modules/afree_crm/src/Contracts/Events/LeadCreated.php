<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: a lead was created.
 * Other modules subscribe to "crm.lead_created.v1".
 */
final readonly class LeadCreated implements IntegrationEvent
{
    public function __construct(
        public string $leadId,
        public string $name,
        public string $source,
    ) {}

    public static function eventName(): string
    {
        return 'crm.lead_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'lead_id' => $this->leadId,
            'name' => $this->name,
            'source' => $this->source,
        ];
    }
}
