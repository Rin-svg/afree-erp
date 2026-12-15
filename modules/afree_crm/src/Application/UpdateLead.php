<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Crm\Domain\CrmClosed;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Infrastructure\Lead;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the editable fields of an open lead, including its progress
 * between "new", "contacted" and "qualified". Converting and disqualifying
 * have their own use cases; a closed lead is read-only.
 */
final class UpdateLead
{
    private const array EDITABLE = ['name', 'company_name', 'email', 'phone', 'source', 'status', 'notes'];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $leadId, array $data): Lead
    {
        return $this->database->transaction(function () use ($leadId, $data): Lead {
            $lead = $this->records->lead($leadId, lock: true);

            if (! $lead->isOpen()) {
                throw CrmClosed::lead($lead->id, $lead->status);
            }

            $changes = array_intersect_key($data, array_flip(self::EDITABLE));

            if (array_key_exists('name', $changes)) {
                $changes['name'] = trim((string) $changes['name']);

                if ($changes['name'] === '') {
                    throw CrmInvalid::emptyName();
                }
            }

            if (array_key_exists('status', $changes) && ! in_array($changes['status'], LeadStatus::openValues(), true)) {
                unset($changes['status']);
            }

            $before = $lead->only(array_keys($changes));
            $lead->fill($changes);

            if ($lead->isDirty()) {
                $lead->save();

                $this->audit->record('crm.lead.updated', 'afreecrm_lead', $lead->id, [
                    'before' => $before,
                    'after' => $lead->only(array_keys($changes)),
                ]);
            }

            return $lead;
        });
    }
}
