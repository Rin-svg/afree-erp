<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Service\Contracts\Events\MaterialRecorded as MaterialRecordedEvent;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Afree\Service\Infrastructure\Material;
use Illuminate\Database\ConnectionInterface;

final class RecordMaterial
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(
        string $interventionId,
        string $actorId,
        string $label,
        string $quantity,
        ?string $unit,
    ): Material {
        return $this->database->transaction(function () use ($interventionId, $actorId, $label, $quantity, $unit): Material {
            $intervention = Intervention::query()->lockForUpdate()->findOrFail($interventionId);
            if ($intervention->status !== InterventionStatus::InProgress) {
                throw InterventionRuleViolation::invalidTransition();
            }

            $label = trim($label);
            if (
                $label === ''
                || preg_match('/\A\d{1,11}(?:\.\d{1,3})?\z/', $quantity) !== 1
                || preg_match('/[1-9]/', $quantity) !== 1
            ) {
                throw InterventionRuleViolation::invalidMaterial();
            }

            $material = Material::query()->create([
                'intervention_id' => $intervention->id,
                'recorded_by_user_id' => $actorId,
                'label' => $label,
                'quantity' => $quantity,
                'unit' => $unit !== null && trim($unit) !== '' ? trim($unit) : null,
                'recorded_at' => now(),
            ]);

            $this->events->publish(new MaterialRecordedEvent(
                $material->id,
                $intervention->id,
                $material->label,
                $material->quantity,
                $material->unit,
            ));
            $this->audit->record(
                'service.material.recorded',
                'afreeservice_material',
                $material->id,
                ['after' => [
                    'intervention_id' => $intervention->id,
                    'label' => $material->label,
                    'quantity' => $material->quantity,
                    'unit' => $material->unit,
                ]],
            );

            return $material;
        });
    }
}
