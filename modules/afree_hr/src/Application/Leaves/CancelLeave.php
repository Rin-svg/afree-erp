<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Database\ConnectionInterface;

/** Annule une demande encore en attente : ses jours reviennent dans le solde. */
final class CancelLeave
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly LeaveRequestLookup $requests,
    ) {}

    public function __invoke(string $leaveRequestId): LeaveRequest
    {
        return $this->database->transaction(function () use ($leaveRequestId): LeaveRequest {
            $leaveRequest = $this->requests->getPending($leaveRequestId);
            $leaveRequest->fill(['status' => LeaveStatus::Cancelled->value])->save();

            $this->audit->record('hr.leave.cancelled', 'hr_leave_request', $leaveRequest->id, [
                'after' => ['status' => LeaveStatus::Cancelled->value],
            ]);

            return $leaveRequest;
        });
    }
}
