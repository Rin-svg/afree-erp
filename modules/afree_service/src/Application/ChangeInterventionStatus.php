<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Service\Contracts\Events\InterventionStatusChanged;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Afree\Service\Infrastructure\WorkLog;
use Illuminate\Database\ConnectionInterface;

final class ChangeInterventionStatus
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(
        string $id,
        InterventionStatus $target,
        ?string $completionSummary = null,
    ): Intervention {
        return $this->database->transaction(function () use ($id, $target, $completionSummary): Intervention {
            $intervention = Intervention::query()->lockForUpdate()->findOrFail($id);
            $previous = $intervention->status;

            if ($target === InterventionStatus::InProgress && $previous === InterventionStatus::Planned) {
                $intervention->started_at = now();
            } elseif ($target === InterventionStatus::Completed && $previous === InterventionStatus::InProgress) {
                if (! WorkLog::query()->where('intervention_id', $intervention->id)->exists()) {
                    throw InterventionRuleViolation::missingWorkLog();
                }

                $summary = trim((string) $completionSummary);
                if ($summary === '') {
                    throw InterventionRuleViolation::missingCompletionSummary();
                }

                $intervention->completion_summary = $summary;
                $intervention->completed_at = now();
            } elseif ($target === InterventionStatus::Cancelled
                && in_array($previous, [InterventionStatus::Planned, InterventionStatus::InProgress], true)) {
                // Cancellation is allowed before work starts or while it is in progress.
            } else {
                throw InterventionRuleViolation::invalidTransition();
            }

            $intervention->status = $target;
            $intervention->save();

            $this->events->publish(new InterventionStatusChanged(
                $intervention->id,
                $intervention->partner_id,
                $intervention->status,
            ));
            $this->audit->record(
                'service.intervention.status_changed',
                'afreeservice_intervention',
                $intervention->id,
                ['before' => ['status' => $previous->value], 'after' => ['status' => $target->value]],
            );

            return $intervention;
        });
    }
}
