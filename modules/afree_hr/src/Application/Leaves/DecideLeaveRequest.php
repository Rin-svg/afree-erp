<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Contracts\Events\LeaveApproved;
use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Valide ou refuse une demande en attente. Un responsable ne peut pas
 * décider de sa propre demande. La validation publie hr.leave_approved.v1.
 */
final class DecideLeaveRequest
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly LeaveRequestFinder $requests,
        private readonly EmployeeLookup $employees,
    ) {}

    public function approve(string $leaveRequestId, ?string $deciderId, ?string $comment): LeaveRequest
    {
        return $this->decide($leaveRequestId, LeaveStatus::Approved, $deciderId, $comment);
    }

    public function reject(string $leaveRequestId, ?string $deciderId, ?string $comment): LeaveRequest
    {
        return $this->decide($leaveRequestId, LeaveStatus::Rejected, $deciderId, $comment);
    }

    private function decide(string $leaveRequestId, LeaveStatus $decision, ?string $deciderId, ?string $comment): LeaveRequest
    {
        return $this->database->transaction(function () use ($leaveRequestId, $decision, $deciderId, $comment): LeaveRequest {
            $leaveRequest = $this->requests->findPending($leaveRequestId);
            $employee = $this->employees->get($leaveRequest->employee_id);

            if ($deciderId !== null && $employee->user_id === $deciderId) {
                throw LeaveConflict::selfApproval();
            }

            $leaveRequest->fill([
                'status' => $decision->value,
                'decided_by' => $deciderId,
                'decided_at' => Carbon::now(),
                'decision_comment' => $comment,
            ])->save();

            if ($decision === LeaveStatus::Approved) {
                $this->events->publish(new LeaveApproved(
                    $leaveRequest->id,
                    $employee->id,
                    $leaveRequest->leaveType->code,
                    Employee::day($leaveRequest->start_date),
                    Employee::day($leaveRequest->end_date),
                    $leaveRequest->days,
                ));
            }

            $this->audit->record('hr.leave.'.$decision->value, 'hr_leave_request', $leaveRequest->id, [
                'after' => ['status' => $decision->value, 'decision_comment' => $comment],
            ]);

            return $leaveRequest;
        });
    }
}
