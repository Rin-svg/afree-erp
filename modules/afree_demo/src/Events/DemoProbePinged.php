<?php

declare(strict_types=1);

namespace Afree\Demo\Events;

final readonly class DemoProbePinged
{
    public function __construct(
        public string $probeId,
    ) {}
}
