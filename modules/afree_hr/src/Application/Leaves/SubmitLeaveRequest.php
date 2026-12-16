<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Leaves;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Hr\Application\Employees\EmployeeLookup;
use Afree\Hr\Domain\LeaveConflict;
use Afree\Hr\Domain\LeaveRequestInvalid;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Domain\LeaveTypeNotFound;
use Afree\Hr\Domain\WorkingDays;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Database\ConnectionInterface;

/**
 * Enregistre une demande de congé en attente. Règles : employé actif, type
 * actif, une seule année, au moins un jour ouvré, pas de chevauchement avec
 * une autre demande, et solde suffisant pour les types plafonnés.
 */
final class SubmitLeaveRequest
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
        private readonly LeaveTypeCatalog $leaveTypes,
        private readonly LeaveBalance $balances,
    ) {}

    /** @param array{employee_id: string, leave_type_id: string, start_date: string, end_date: string, reason?: string|null} $input */
    public function __invoke(array $input, ?string $requestedBy): LeaveRequest
    {
        return $this->database->transaction(function () use ($input, $requestedBy): LeaveRequest {
            $employee = $this->employees->getActive($input['employee_id']);
            // Verrou sur le dossier : deux demandes simultanées ne peuvent pas dépasser le solde.
            Employee::query()->whereKey($employee->id)->lockForUpdate()->first();

            $leaveType = $this->leaveTypes->find($input['leave_type_id']);
            if (! $leaveType->is_active) {
                throw LeaveTypeNotFound::inactive($leaveType->code);
            }

            $start = $input['start_date'];
            $end = $input['end_date'];
            $this->assertPeriod($employee, $start, $end);

            $days = WorkingDays::between($start, $end);
            if ($days === 0) {
                throw LeaveRequestInvalid::noWorkingDay();
            }

            $this->assertNoOverlap($employee, $start, $end);

            $balance = $this->balances->of($employee, $leaveType, (int) substr($start, 0, 4));
            if ($balance['remaining'] !== null && (float) $balance['remaining'] < $days) {
                throw LeaveConflict::insufficientBalance($balance['remaining']);
            }

            $leaveRequest = LeaveRequest::query()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $start,
                'end_date' => $end,
                'days' => $days,
                'reason' => $input['reason'] ?? null,
                'status' => LeaveStatus::Pending->value,
                'requested_by' => $requestedBy,
            ]);

            $this->audit->record('hr.leave.requested', 'hr_leave_request', $leaveRequest->id, [
                'after' => $leaveRequest->only(['employee_id', 'leave_type_id', 'start_date', 'end_date', 'days']),
            ]);

            return $leaveRequest->refresh();
        });
    }

    private function assertPeriod(Employee $employee, string $start, string $end): void
    {
        if ($end < $start) {
            throw LeaveRequestInvalid::endBeforeStart();
        }

        if (substr($start, 0, 4) !== substr($end, 0, 4)) {
            throw LeaveRequestInvalid::acrossYears();
        }

        if ($start < Employee::day($employee->hire_date)) {
            throw LeaveRequestInvalid::beforeHire();
        }
    }

    private function assertNoOverlap(Employee $employee, string $start, string $end): void
    {
        $overlap = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value])
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->exists();

        if ($overlap) {
            throw LeaveConflict::overlap();
        }
    }
}
