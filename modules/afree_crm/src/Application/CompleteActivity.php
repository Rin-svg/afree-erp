<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Crm\Infrastructure\Activity;
use Illuminate\Database\ConnectionInterface;

/** Marks an activity as done. Completing it twice is a no-op. */
final class CompleteActivity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $activityId): Activity
    {
        return $this->database->transaction(function () use ($activityId): Activity {
            $activity = $this->records->activity($activityId);

            if ($activity->completed_at !== null) {
                return $activity;
            }

            $activity->completed_at = now();
            $activity->save();

            $this->audit->record('crm.activity.completed', 'afreecrm_activity', $activity->id, [
                'after' => ['completed_at' => $activity->completed_at->toIso8601String()],
            ]);

            return $activity;
        });
    }
}
