<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\OpportunityLost;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Closes an opportunity as lost. The reason is mandatory, for later analysis. */
final class LoseOpportunity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly CrmNotifier $notifier,
    ) {}

    public function __invoke(string $opportunityId, string $reason): Opportunity
    {
        return $this->database->transaction(function () use ($opportunityId, $reason): Opportunity {
            $reason = trim($reason);

            if ($reason === '') {
                throw CrmInvalid::lostWithoutReason();
            }

            $opportunity = $this->records->opportunity($opportunityId, lock: true);

            if (! $opportunity->isOpen()) {
                throw CrmClosed::opportunity($opportunity->id, $opportunity->stage);
            }

            $before = $opportunity->only(['stage', 'probability']);
            $opportunity->stage = OpportunityStage::Lost->value;
            $opportunity->probability = OpportunityStage::Lost->defaultProbability();
            $opportunity->lost_reason = $reason;
            $opportunity->closed_at = Carbon::now();
            $opportunity->save();

            $this->events->publish(new OpportunityLost($opportunity->id, $reason));

            $this->audit->record('crm.opportunity.lost', 'afreecrm_opportunity', $opportunity->id, [
                'before' => $before,
                'after' => [...$opportunity->only(['stage', 'probability']), 'lost_reason' => $reason],
            ]);

            $this->notifier->opportunityClosed($opportunity);

            return $opportunity;
        });
    }
}
