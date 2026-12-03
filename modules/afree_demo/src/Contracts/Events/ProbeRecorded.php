<?php

declare(strict_types=1);

namespace Afree\Demo\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;

/**
 * Public event of the demo module: a probe was recorded.
 * Other modules subscribe to "demo.probe_recorded.v1".
 */
final readonly class ProbeRecorded implements IntegrationEvent
{
    public function __construct(
        public string $probeId,
        public string $number,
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
        return [
            'probe_id' => $this->probeId,
            'number' => $this->number,
        ];
    }
}
