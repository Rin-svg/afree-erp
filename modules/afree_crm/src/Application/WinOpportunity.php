<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\OpportunityWon;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Closes an opportunity as won. A won deal always belongs to an active
 * customer: the one given here, or the one already attached. The
 * "crm.opportunity_won" event lets the sales module prepare a quotation.
 */
final class WinOpportunity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly CustomerCheck $customers,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly CrmNotifier $notifier,
    ) {}

    public function __invoke(string $opportunityId, ?string $partnerId = null): Opportunity
    {
        return $this->database->transaction(function () use ($opportunityId, $partnerId): Opportunity {
            $opportunity = $this->records->opportunity($opportunityId, lock: true);

            if (! $opportunity->isOpen()) {
                throw CrmClosed::opportunity($opportunity->id, $opportunity->stage);
            }

            $partnerId = $partnerId !== null && $partnerId !== '' ? $partnerId : $opportunity->partner_id;

            if ($partnerId === null) {
                throw CrmInvalid::wonWithoutCustomer();
            }

            $this->customers->assertActiveCustomer($partnerId);

            $before = $opportunity->only(['stage', 'probability', 'partner_id']);
            $opportunity->partner_id = $partnerId;
            $opportunity->stage = OpportunityStage::Won->value;
            $opportunity->probability = OpportunityStage::Won->defaultProbability();
            $opportunity->closed_at = Carbon::now();
            $opportunity->save();

            $money = $opportunity->money();
            $this->events->publish(new OpportunityWon($opportunity->id, $partnerId, $opportunity->title, $money->amount(), $money->currency()));

            $this->audit->record('crm.opportunity.won', 'afreecrm_opportunity', $opportunity->id, [
                'before' => $before,
                'after' => $opportunity->only(['stage', 'probability', 'partner_id']),
            ]);

            $this->notifier->opportunityClosed($opportunity);

            return $opportunity;
        });
    }
}
