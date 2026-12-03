<?php

declare(strict_types=1);

namespace Afree\Demo\Listeners;

use Afree\Demo\Events\DemoProbePinged;
use Illuminate\Database\ConnectionInterface;

final class RecordDemoProbePing
{
    public function __construct(
        private readonly ConnectionInterface $database,
    ) {}

    public function handle(DemoProbePinged $event): void
    {
        $this->database->table('demo_probe')
            ->where('id', $event->probeId)
            ->update([
                'status' => 'pinged',
                'updated_at' => now(),
            ]);
    }
}
