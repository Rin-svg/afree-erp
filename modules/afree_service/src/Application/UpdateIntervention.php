<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Database\ConnectionInterface;

final class UpdateIntervention
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerDirectory $partners,
        private readonly OrganizationContext $organization,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data */
    public function __invoke(string $id, array $data): Intervention
    {
        return $this->database->transaction(function () use ($id, $data): Intervention {
            $intervention = Intervention::query()->lockForUpdate()->findOrFail($id);
            if ($intervention->status !== InterventionStatus::Planned) {
                throw InterventionRuleViolation::invalidTransition();
            }

            $partnerId = is_string($data['partner_id'] ?? null) ? $data['partner_id'] : '';
            $partner = $this->partners->lookup($partnerId);
            if ($partner === null || ! $partner->isCustomer || $partner->status !== 'active') {
                throw InterventionRuleViolation::customerUnavailable();
            }

            $technicianId = is_string($data['technician_id'] ?? null) && $data['technician_id'] !== ''
                ? $data['technician_id']
                : null;

            if ($technicianId !== null) {
                $exists = User::query()
                    ->whereKey($technicianId)
                    ->where('organization_id', $this->organization->require())
                    ->where('is_active', true)
                    ->exists();

                if (! $exists) {
                    throw InterventionRuleViolation::technicianUnavailable();
                }
            }

            $before = [
                'partner_id' => $intervention->partner_id,
                'title' => $intervention->title,
                'description' => $intervention->description,
                'scheduled_at' => $intervention->scheduled_at?->toIso8601String(),
                'technician_id' => $intervention->technician_id,
            ];
            $intervention->fill([
                'partner_id' => $partnerId,
                'title' => trim((string) ($data['title'] ?? '')),
                'description' => $this->nullableString($data['description'] ?? null),
                'scheduled_at' => $this->nullableString($data['scheduled_at'] ?? null),
                'technician_id' => $technicianId,
            ]);

            if ($intervention->title === '') {
                throw new InterventionRuleViolation('title', 'errors.title_required');
            }

            $intervention->save();
            $this->audit->record(
                'service.intervention.updated',
                'afreeservice_intervention',
                $intervention->id,
                ['before' => $before, 'after' => [
                    'partner_id' => $intervention->partner_id,
                    'title' => $intervention->title,
                    'description' => $intervention->description,
                    'scheduled_at' => $intervention->scheduled_at?->toIso8601String(),
                    'technician_id' => $intervention->technician_id,
                ]],
            );

            return $intervention;
        });
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
