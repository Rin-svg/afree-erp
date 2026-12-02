<?php

declare(strict_types=1);

namespace Afree\Demo\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Keeps a per-organization count of recorded probes. Shows the expected
 * shape of a module listener: declared in module.json, idempotent, and
 * writing only to its own module's tables.
 */
final class RecordProbeActivity implements EventListener
{
    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly OrganizationContext $organizations,
        private readonly ConnectionInterface $database,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once('demo.record_probe_activity', $event->messageId, function (): void {
            $organizationId = $this->organizations->require();
            $now = Carbon::now();

            $this->database->table('demo_probe_stats')->insertOrIgnore([
                'organization_id' => $organizationId,
                'recorded' => 0,
                'updated_at' => $now,
            ]);
            $this->database->table('demo_probe_stats')
                ->where('organization_id', $organizationId)
                ->update([
                    'recorded' => $this->database->raw('recorded + 1'),
                    'updated_at' => $now,
                ]);
        });
    }
}
