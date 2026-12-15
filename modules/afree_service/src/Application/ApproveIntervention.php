<?php

declare(strict_types=1);

namespace Afree\Service\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Service\Contracts\Events\CustomerApproved;
use Afree\Service\Domain\InterventionRuleViolation;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Illuminate\Database\ConnectionInterface;

final class ApproveIntervention
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $id, string $actorId, string $approverName): Intervention
    {
        return $this->database->transaction(function () use ($id, $actorId, $approverName): Intervention {
            $intervention = Intervention::query()->lockForUpdate()->findOrFail($id);
            if ($intervention->status !== InterventionStatus::Completed) {
                throw InterventionRuleViolation::invalidTransition();
            }

            if ($intervention->customer_approved_at !== null) {
                throw InterventionRuleViolation::alreadyApproved();
            }

            $approverName = trim($approverName);
            if ($approverName === '') {
                throw InterventionRuleViolation::missingApproverName();
            }

            $intervention->customer_approval_name = $approverName;
            $intervention->customer_approved_by_user_id = $actorId;
            $intervention->customer_approved_at = now();
            $intervention->save();

            $this->events->publish(new CustomerApproved(
                $intervention->id,
                $intervention->partner_id,
                $approverName,
            ));
            $this->audit->record(
                'service.intervention.customer_approved',
                'afreeservice_intervention',
                $intervention->id,
                ['after' => [
                    'customer_approval_name' => $approverName,
                    'customer_approved_by_user_id' => $actorId,
                    'customer_approved_at' => $intervention->customer_approved_at?->toIso8601String(),
                ]],
            );

            return $intervention;
        });
    }
}
