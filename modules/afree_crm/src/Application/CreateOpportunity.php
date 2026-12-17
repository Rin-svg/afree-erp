<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\OpportunityCreated;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;

/**
 * Opens an opportunity in one of the open stages of the pipeline. It follows
 * a lead, a customer, or both: a lead already converted lends its customer.
 * A disqualified lead cannot receive a new opportunity.
 */
final class CreateOpportunity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly CustomerCheck $customers,
        private readonly AmountParser $amounts,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly CrmUsers $users,
        private readonly CrmNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Opportunity
    {
        return $this->database->transaction(function () use ($data): Opportunity {
            $title = trim((string) ($data['title'] ?? ''));

            if ($title === '') {
                throw CrmInvalid::emptyTitle();
            }

            $leadId = is_string($data['lead_id'] ?? null) && $data['lead_id'] !== '' ? $data['lead_id'] : null;
            $partnerId = is_string($data['partner_id'] ?? null) && $data['partner_id'] !== '' ? $data['partner_id'] : null;

            $ownerRequest = $data['owner_user_id'] ?? null;

            if ($leadId !== null) {
                $lead = $this->records->lead($leadId);
                $ownerRequest = is_string($ownerRequest) && $ownerRequest !== '' ? $ownerRequest : $lead->owner_user_id;

                if ($lead->status === LeadStatus::Disqualified->value) {
                    throw CrmInvalid::leadNotOpen($lead->id);
                }

                $partnerId ??= $lead->partner_id;
            }

            if ($leadId === null && $partnerId === null) {
                throw CrmInvalid::missingOrigin();
            }

            if ($partnerId !== null) {
                $this->customers->assertActiveCustomer($partnerId);
            }

            $stage = OpportunityStage::tryFrom((string) ($data['stage'] ?? '')) ?? OpportunityStage::Prospecting;

            if (! $stage->isOpen()) {
                throw CrmInvalid::closedStage($stage->value);
            }

            $money = $this->amounts->parse($data['amount'] ?? null, $data['currency'] ?? null);
            $probability = $this->probability($data['probability'] ?? null, $stage);

            $opportunity = Opportunity::query()->create([
                'title' => $title,
                'lead_id' => $leadId,
                'partner_id' => $partnerId,
                'stage' => $stage->value,
                'amount' => $money->amount(),
                'currency' => $money->currency(),
                'probability' => $probability,
                'expected_close_date' => $data['expected_close_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'owner_user_id' => $this->users->resolve($ownerRequest),
            ]);

            $this->events->publish(new OpportunityCreated(
                $opportunity->id,
                $opportunity->title,
                $opportunity->partner_id,
                $opportunity->stage,
                $money->amount(),
                $money->currency(),
            ));

            $this->audit->record('crm.opportunity.created', 'afreecrm_opportunity', $opportunity->id, [
                'after' => [
                    'title' => $title,
                    'lead_id' => $leadId,
                    'partner_id' => $partnerId,
                    'stage' => $stage->value,
                    'amount' => $money->amount(),
                    'currency' => $money->currency(),
                    'probability' => $probability,
                    'owner_user_id' => $opportunity->owner_user_id,
                ],
            ]);

            $this->notifier->opportunityAssigned($opportunity);

            return $opportunity;
        });
    }

    private function probability(mixed $value, OpportunityStage $stage): int
    {
        if ($value === null || $value === '') {
            return $stage->defaultProbability();
        }

        $probability = filter_var($value, FILTER_VALIDATE_INT);

        if ($probability === false || $probability < 0 || $probability > 100) {
            throw CrmInvalid::invalidProbability();
        }

        return $probability;
    }
}
