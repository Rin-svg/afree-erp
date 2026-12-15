<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: an opportunity entered the pipeline.
 * Other modules subscribe to "crm.opportunity_created.v1".
 */
final readonly class OpportunityCreated implements IntegrationEvent
{
    public function __construct(
        public string $opportunityId,
        public string $title,
        public ?string $partnerId,
        public string $stage,
        public string $amount,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'crm.opportunity_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'opportunity_id' => $this->opportunityId,
            'title' => $this->title,
            'partner_id' => $this->partnerId,
            'stage' => $this->stage,
            'amount' => $this->amount,
            'currency' => $this->currency,
        ];
    }
}
