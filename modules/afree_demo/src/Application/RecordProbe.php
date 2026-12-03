<?php

declare(strict_types=1);

namespace Afree\Demo\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Demo\Contracts\Events\ProbeRecorded;
use Afree\Demo\Infrastructure\Probe;
use Illuminate\Database\ConnectionInterface;

/**
 * Reference use case: one transaction stores the record, takes its gapless
 * number, publishes the integration event through the outbox and writes the
 * audit entry. Either all of it is committed, or none of it.
 */
final class RecordProbe
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public static function sequence(): SequenceDefinition
    {
        return new SequenceDefinition('demo.probe', 'PRB', SequenceReset::Never);
    }

    public function __invoke(string $status): Probe
    {
        return $this->database->transaction(function () use ($status): Probe {
            // Number last, right before the insert: the counter stays locked
            // until the transaction ends.
            $probe = Probe::query()->create([
                'number' => $this->numberer->next(self::sequence()),
                'status' => $status,
            ]);

            $this->events->publish(new ProbeRecorded($probe->id, (string) $probe->number));
            $this->audit->record('demo.probe.recorded', 'demo_probe', $probe->id, ['after' => [
                'number' => $probe->number,
                'status' => $probe->status,
            ]]);

            return $probe;
        });
    }
}
