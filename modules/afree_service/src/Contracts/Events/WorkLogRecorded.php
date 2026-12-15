<?php

declare(strict_types=1);

namespace Afree\Service\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

final readonly class WorkLogRecorded implements IntegrationEvent
{
    public function __construct(
        public string $workLogId,
        public string $interventionId,
        public int $durationMinutes,
    ) {}

    public static function eventName(): string
    {
        return 'service.work_log_recorded';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'work_log_id' => $this->workLogId,
            'intervention_id' => $this->interventionId,
            'duration_minutes' => $this->durationMinutes,
        ];
    }
}
