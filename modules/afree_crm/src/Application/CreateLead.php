<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Crm\Contracts\Events\LeadCreated;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Domain\LeadSource;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Infrastructure\Lead;
use Illuminate\Database\ConnectionInterface;

/**
 * Records a new lead. The row, the outbox event and the audit entry live in
 * one transaction: either all three commit, or none of them.
 */
final class CreateLead
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly CrmUsers $users,
        private readonly CrmNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Lead
    {
        return $this->database->transaction(function () use ($data): Lead {
            $name = trim((string) ($data['name'] ?? ''));

            if ($name === '') {
                throw CrmInvalid::emptyName();
            }

            $status = (string) ($data['status'] ?? LeadStatus::New->value);

            $lead = Lead::query()->create([
                'name' => $name,
                'company_name' => $data['company_name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'source' => (string) ($data['source'] ?? LeadSource::Other->value),
                'status' => in_array($status, LeadStatus::openValues(), true) ? $status : LeadStatus::New->value,
                'notes' => $data['notes'] ?? null,
                'owner_user_id' => $this->users->resolve($data['owner_user_id'] ?? null),
            ]);

            $this->events->publish(new LeadCreated($lead->id, $lead->name, $lead->source));

            $this->audit->record('crm.lead.created', 'afreecrm_lead', $lead->id, [
                'after' => $lead->only(['name', 'company_name', 'email', 'phone', 'source', 'status', 'owner_user_id']),
            ]);

            $this->notifier->leadAssigned($lead);

            return $lead;
        });
    }
}
