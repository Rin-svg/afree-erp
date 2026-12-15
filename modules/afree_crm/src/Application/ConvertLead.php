<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\LeadConverted;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Turns a lead into a customer: the lead is linked to an active customer of
 * afree_partners (checked through its public contract, never written by the
 * CRM), its open opportunities follow that customer, and an opportunity can
 * be opened in the same step.
 *
 * Only CRM tables are written, in one transaction (ADR 0005). The partner is
 * created beforehand in afree_partners, by its own screens or API.
 */
final class ConvertLead
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly CustomerCheck $customers,
        private readonly CreateOpportunity $createOpportunity,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  array<string, mixed>|null  $opportunity  validated input of the opportunity to open, if any
     * @return array{lead: Lead, opportunity: Opportunity|null}
     */
    public function __invoke(string $leadId, string $partnerId, ?array $opportunity = null): array
    {
        return $this->database->transaction(function () use ($leadId, $partnerId, $opportunity): array {
            $lead = $this->records->lead($leadId, lock: true);

            if (! $lead->isOpen()) {
                throw CrmClosed::lead($lead->id, $lead->status);
            }

            $this->customers->assertActiveCustomer($partnerId);

            $before = $lead->status;
            $lead->status = LeadStatus::Converted->value;
            $lead->partner_id = $partnerId;
            $lead->converted_at = Carbon::now();
            $lead->save();

            Opportunity::query()
                ->where('lead_id', $lead->id)
                ->whereNull('partner_id')
                ->whereIn('stage', OpportunityStage::openValues())
                ->update(['partner_id' => $partnerId]);

            $created = null;

            if ($opportunity !== null) {
                $created = ($this->createOpportunity)([...$opportunity, 'lead_id' => $lead->id, 'partner_id' => $partnerId]);
            }

            $this->events->publish(new LeadConverted($lead->id, $partnerId, $created?->id));

            $this->audit->record('crm.lead.converted', 'afreecrm_lead', $lead->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $lead->status, 'partner_id' => $partnerId, 'opportunity_id' => $created?->id],
            ]);

            return ['lead' => $lead, 'opportunity' => $created];
        });
    }
}
