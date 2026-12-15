<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: an opportunity was won; the sales module may prepare a quotation.
 * Other modules subscribe to "crm.opportunity_won.v1".
 */
final readonly class OpportunityWon implements IntegrationEvent
{
    public function __construct(
        public string $opportunityId,
        public string $partnerId,
        public string $title,
        public string $amount,
        public string $currency,
    ) {}

    public static function eventName(): string
    {
        return 'crm.opportunity_won';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'opportunity_id' => $this->opportunityId,
            'partner_id' => $this->partnerId,
            'title' => $this->title,
            'amount' => $this->amount,
            'currency' => $this->currency,
        ];
    }
}
