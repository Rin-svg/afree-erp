<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\LeadDisqualified;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Closes a lead that will not become a customer. The reason is mandatory;
 * the open opportunities of the lead are lost with the same reason, so the
 * pipeline never keeps deals nobody follows.
 */
final class DisqualifyLead
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $leadId, string $reason): Lead
    {
        return $this->database->transaction(function () use ($leadId, $reason): Lead {
            $reason = trim($reason);

            if ($reason === '') {
                throw CrmInvalid::disqualifiedWithoutReason();
            }

            $lead = $this->records->lead($leadId, lock: true);

            if (! $lead->isOpen()) {
                throw CrmClosed::lead($lead->id, $lead->status);
            }

            $before = $lead->status;
            $lead->status = LeadStatus::Disqualified->value;
            $lead->disqualified_reason = $reason;
            $lead->save();

            $lost = Opportunity::query()
                ->where('lead_id', $lead->id)
                ->whereIn('stage', OpportunityStage::openValues())
                ->update([
                    'stage' => OpportunityStage::Lost->value,
                    'probability' => 0,
                    'lost_reason' => $reason,
                    'closed_at' => Carbon::now(),
                ]);

            $this->events->publish(new LeadDisqualified($lead->id, $reason));

            $this->audit->record('crm.lead.disqualified', 'afreecrm_lead', $lead->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $lead->status, 'disqualified_reason' => $reason, 'opportunities_lost' => $lost],
            ]);

            return $lead;
        });
    }
}
