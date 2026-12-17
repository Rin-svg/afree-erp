<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the editable fields of an open opportunity. The stage moves
 * through MoveOpportunityStage, WinOpportunity and LoseOpportunity; a won or
 * lost opportunity is read-only.
 */
final class UpdateOpportunity
{
    private const array EDITABLE = ['title', 'partner_id', 'amount', 'currency', 'probability', 'expected_close_date', 'notes', 'owner_user_id'];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly CustomerCheck $customers,
        private readonly AmountParser $amounts,
        private readonly AuditTrail $audit,
        private readonly CrmUsers $users,
        private readonly CrmNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $opportunityId, array $data): Opportunity
    {
        return $this->database->transaction(function () use ($opportunityId, $data): Opportunity {
            $opportunity = $this->records->opportunity($opportunityId, lock: true);

            if (! $opportunity->isOpen()) {
                throw CrmClosed::opportunity($opportunity->id, $opportunity->stage);
            }

            $changes = array_intersect_key($data, array_flip(self::EDITABLE));

            if (array_key_exists('title', $changes)) {
                $changes['title'] = trim((string) $changes['title']);

                if ($changes['title'] === '') {
                    throw CrmInvalid::emptyTitle();
                }
            }

            if (array_key_exists('partner_id', $changes)) {
                $partnerId = is_string($changes['partner_id']) && $changes['partner_id'] !== '' ? $changes['partner_id'] : null;

                if ($partnerId !== null && $partnerId !== $opportunity->partner_id) {
                    $this->customers->assertActiveCustomer($partnerId);
                }

                if ($partnerId === null && $opportunity->lead_id === null) {
                    throw CrmInvalid::missingOrigin();
                }

                $changes['partner_id'] = $partnerId;
            }

            if (array_key_exists('amount', $changes) || array_key_exists('currency', $changes)) {
                $money = $this->amounts->parse(
                    $changes['amount'] ?? $opportunity->money()->amount(),
                    $changes['currency'] ?? null,
                );
                $changes['amount'] = $money->amount();
                $changes['currency'] = $money->currency();
            }

            if (array_key_exists('probability', $changes)) {
                $probability = filter_var($changes['probability'], FILTER_VALIDATE_INT);

                if ($probability === false || $probability < 0 || $probability > 100) {
                    throw CrmInvalid::invalidProbability();
                }

                $changes['probability'] = $probability;
            }

            if (array_key_exists('owner_user_id', $changes)) {
                $changes['owner_user_id'] = $this->users->resolve($changes['owner_user_id']);
            }

            $before = $this->snapshot($opportunity, array_keys($changes));
            $opportunity->fill($changes);

            if ($opportunity->isDirty()) {
                $ownerChanged = $opportunity->isDirty('owner_user_id');
                $opportunity->save();

                if ($ownerChanged) {
                    $this->notifier->opportunityAssigned($opportunity);
                }

                $this->audit->record('crm.opportunity.updated', 'afreecrm_opportunity', $opportunity->id, [
                    'before' => $before,
                    'after' => $this->snapshot($opportunity, array_keys($changes)),
                ]);
            }

            return $opportunity;
        });
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function snapshot(Opportunity $opportunity, array $keys): array
    {
        $values = $opportunity->only($keys);

        if (array_key_exists('expected_close_date', $values)) {
            $values['expected_close_date'] = $opportunity->expected_close_date?->toDateString();
        }

        return $values;
    }
}
