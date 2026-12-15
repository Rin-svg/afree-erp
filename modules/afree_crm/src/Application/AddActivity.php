<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Crm\Domain\ActivityType;
use Afree\Crm\Domain\CrmInvalid;
use Afree\Crm\Infrastructure\Activity;
use Illuminate\Database\ConnectionInterface;

/**
 * Records a call, e-mail, meeting, task or note on exactly one lead or one
 * opportunity of the current organization. Notes stay possible after the
 * record is closed: the history of a deal keeps growing.
 */
final class AddActivity
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CrmRecords $records,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(?string $leadId, ?string $opportunityId, array $data): Activity
    {
        return $this->database->transaction(function () use ($leadId, $opportunityId, $data): Activity {
            if (($leadId === null) === ($opportunityId === null)) {
                throw CrmInvalid::activityTarget();
            }

            if ($leadId !== null) {
                $this->records->lead($leadId);
            } else {
                $this->records->opportunity((string) $opportunityId);
            }

            $subject = trim((string) ($data['subject'] ?? ''));

            if ($subject === '') {
                throw CrmInvalid::emptySubject();
            }

            $type = ActivityType::tryFrom((string) ($data['type'] ?? '')) ?? ActivityType::Note;
            $done = (bool) ($data['completed'] ?? false) || $type === ActivityType::Note;

            $activity = Activity::query()->create([
                'lead_id' => $leadId,
                'opportunity_id' => $opportunityId,
                'type' => $type->value,
                'subject' => $subject,
                'description' => $data['description'] ?? null,
                'due_at' => $data['due_at'] ?? null,
                'completed_at' => $done ? now() : null,
            ]);

            $this->audit->record('crm.activity.added', 'afreecrm_activity', $activity->id, [
                'after' => $activity->only(['lead_id', 'opportunity_id', 'type', 'subject']),
            ]);

            return $activity;
        });
    }
}
