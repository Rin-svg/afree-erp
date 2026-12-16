<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Service\Contracts\Events\WorkLogRecorded as WorkLogRecordedEvent;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Afree\Service\Infrastructure\WorkLog;
use Illuminate\Database\ConnectionInterface;

final class RecordWorkLog
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $interventionId, string $actorId, string $description, int $durationMinutes): WorkLog
    {
        return $this->database->transaction(function () use ($interventionId, $actorId, $description, $durationMinutes): WorkLog {
            $intervention = Intervention::query()->lockForUpdate()->findOrFail($interventionId);
            if ($intervention->status !== InterventionStatus::InProgress) {
                throw InterventionRuleViolation::invalidTransition();
            }

            $description = trim($description);
            if ($description === '') {
                throw InterventionRuleViolation::emptyWorkDescription();
            }

            if ($durationMinutes < 1) {
                throw InterventionRuleViolation::invalidDuration();
            }

            $log = WorkLog::query()->create([
                'intervention_id' => $intervention->id,
                'recorded_by_user_id' => $actorId,
                'description' => $description,
                'duration_minutes' => $durationMinutes,
                'recorded_at' => now(),
            ]);

            $this->events->publish(new WorkLogRecordedEvent($log->id, $intervention->id, $durationMinutes));
            $this->audit->record(
                'service.work_log.recorded',
                'afreeservice_work_log',
                $log->id,
                ['after' => [
                    'intervention_id' => $intervention->id,
                    'duration_minutes' => $durationMinutes,
                ]],
            );

            return $log;
        });
    }
}
