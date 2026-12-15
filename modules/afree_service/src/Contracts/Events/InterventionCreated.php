<?php

declare(strict_types=1);

namespace Afree\Service\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

final readonly class InterventionCreated implements IntegrationEvent
{
    public function __construct(
        public string $interventionId,
        public string $partnerId,
        public string $title,
    ) {}

    public static function eventName(): string
    {
        return 'service.intervention_created';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'intervention_id' => $this->interventionId,
            'partner_id' => $this->partnerId,
            'title' => $this->title,
        ];
    }
}
