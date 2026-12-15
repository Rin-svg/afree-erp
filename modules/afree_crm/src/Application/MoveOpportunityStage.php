<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\OpportunityStageChanged;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;

/**
 * Moves an open opportunity to another open stage of the pipeline. Without
 * an explicit probability, the stage's default one applies. Moving to the
 * current stage is a no-op; "won" and "lost" have their own use cases.
 */
final class MoveOpportunityStage
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $opportunityId, string $stage, ?int $probability = null): Opportunity
    {
        return $this->database->transaction(function () use ($opportunityId, $stage, $probability): Opportunity {
            $opportunity = $this->records->opportunity($opportunityId, lock: true);

            if (! $opportunity->isOpen()) {
                throw CrmClosed::opportunity($opportunity->id, $opportunity->stage);
            }

            $target = OpportunityStage::from($stage);

            if (! $target->isOpen()) {
                throw CrmInvalid::closedStage($target->value);
            }

            if ($probability !== null && ($probability < 0 || $probability > 100)) {
                throw CrmInvalid::invalidProbability();
            }

            if ($target->value === $opportunity->stage && $probability === null) {
                return $opportunity;
            }

            $from = $opportunity->stage;
            $opportunity->stage = $target->value;
            $opportunity->probability = $probability ?? $target->defaultProbability();
            $opportunity->save();

            if ($from !== $target->value) {
                $this->events->publish(new OpportunityStageChanged($opportunity->id, $from, $target->value, $opportunity->probability));
            }

            $this->audit->record('crm.opportunity.stage_changed', 'afreecrm_opportunity', $opportunity->id, [
                'before' => ['stage' => $from],
                'after' => ['stage' => $target->value, 'probability' => $opportunity->probability],
            ]);

            return $opportunity;
        });
    }
}
