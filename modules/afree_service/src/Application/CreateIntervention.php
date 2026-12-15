<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Service\Contracts\Events\InterventionCreated as InterventionCreatedEvent;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Database\ConnectionInterface;

final class CreateIntervention
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerDirectory $partners,
        private readonly OrganizationContext $organization,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data */
    public function __invoke(array $data, string $actorId): Intervention
    {
        return $this->database->transaction(function () use ($data, $actorId): Intervention {
            $partnerId = is_string($data['partner_id'] ?? null) ? $data['partner_id'] : '';
            $partner = $this->partners->lookup($partnerId);

            if ($partner === null || ! $partner->isCustomer || $partner->status !== 'active') {
                throw InterventionRuleViolation::customerUnavailable();
            }

            $technicianId = is_string($data['technician_id'] ?? null) && $data['technician_id'] !== ''
                ? $data['technician_id']
                : null;

            $this->assertTechnician($technicianId);

            $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
            if ($title === '') {
                throw new InterventionRuleViolation('title', 'errors.title_required');
            }

            $intervention = Intervention::query()->create([
                'partner_id' => $partnerId,
                'technician_id' => $technicianId,
                'created_by_user_id' => $actorId,
                'title' => $title,
                'description' => $this->nullableString($data['description'] ?? null),
                'scheduled_at' => $this->nullableString($data['scheduled_at'] ?? null),
                'status' => InterventionStatus::Planned,
            ]);

            $this->events->publish(new InterventionCreatedEvent(
                $intervention->id,
                $intervention->partner_id,
                $intervention->title,
            ));

            $this->audit->record(
                'service.intervention.created',
                'afreeservice_intervention',
                $intervention->id,
                ['after' => [
                    'partner_id' => $intervention->partner_id,
                    'title' => $intervention->title,
                    'scheduled_at' => $intervention->scheduled_at?->toIso8601String(),
                    'technician_id' => $intervention->technician_id,
                ]],
            );

            return $intervention;
        });
    }

    private function assertTechnician(?string $technicianId): void
    {
        if ($technicianId === null) {
            return;
        }

        $exists = User::query()
            ->whereKey($technicianId)
            ->where('organization_id', $this->organization->require())
            ->where('is_active', true)
            ->exists();

        if (! $exists) {
            throw InterventionRuleViolation::technicianUnavailable();
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
