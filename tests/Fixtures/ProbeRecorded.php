<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Base\Contracts\Events\IntegrationEvent;

final readonly class ProbeRecorded implements IntegrationEvent
{
    public function __construct(
        public string $probeId,
        public string $status,
    ) {}

    public static function eventName(): string
    {
        return 'demo.probe_recorded';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return ['probe_id' => $this->probeId, 'status' => $this->status];
    }
}
