<?php

declare(strict_types=1);

namespace Afree\Crm\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event: an open opportunity moved to another stage.
 * Other modules subscribe to "crm.opportunity_stage_changed.v1".
 */
final readonly class OpportunityStageChanged implements IntegrationEvent
{
    public function __construct(
        public string $opportunityId,
        public string $fromStage,
        public string $toStage,
        public int $probability,
    ) {}

    public static function eventName(): string
    {
        return 'crm.opportunity_stage_changed';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'opportunity_id' => $this->opportunityId,
            'from_stage' => $this->fromStage,
            'to_stage' => $this->toStage,
            'probability' => $this->probability,
        ];
    }
}
