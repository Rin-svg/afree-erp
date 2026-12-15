<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Illuminate\Database\ConnectionInterface;

/** Removes an activity entered by mistake. The audit log keeps its trace. */
final class RemoveActivity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $activityId): void
    {
        $this->database->transaction(function () use ($activityId): void {
            $activity = $this->records->activity($activityId);
            $snapshot = $activity->only(['lead_id', 'opportunity_id', 'type', 'subject']);
            $activity->delete();

            $this->audit->record('crm.activity.removed', 'afreecrm_activity', $activityId, ['before' => $snapshot]);
        });
    }
}
