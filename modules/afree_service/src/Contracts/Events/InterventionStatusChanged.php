<?php

declare(strict_types=1);

namespace Afree\Service\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Service\Domain\InterventionStatus;

final readonly class InterventionStatusChanged implements IntegrationEvent
{
    public function __construct(
        public string $interventionId,
        public string $partnerId,
        public InterventionStatus $status,
    ) {}

    public static function eventName(): string
    {
        return 'service.intervention_status_changed';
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
            'status' => $this->status->value,
        ];
    }
}
