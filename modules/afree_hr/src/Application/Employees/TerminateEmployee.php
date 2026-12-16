<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Hr\Contracts\Events\EmployeeTerminated;
use Afree\Hr\Domain\EmployeeInvalid;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Domain\LeaveStatus;
use Afree\Hr\Infrastructure\Employee;
use Afree\Hr\Infrastructure\LeaveRequest;
use Illuminate\Database\ConnectionInterface;

/**
 * Enregistre la sortie d'un employé. Le dossier est gardé (historique) mais
 * passe en lecture seule, et ses demandes de congé encore en attente qui
 * commencent après la sortie sont annulées.
 */
final class TerminateEmployee
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
    ) {}

    public function __invoke(string $employeeId, string $terminatedOn, ?string $reason): Employee
    {
        return $this->database->transaction(function () use ($employeeId, $terminatedOn, $reason): Employee {
            $employee = $this->employees->getActive($employeeId);

            if ($terminatedOn < Employee::day($employee->hire_date)) {
                throw EmployeeInvalid::terminationBeforeHire();
            }

            $employee->fill([
                'status' => EmployeeStatus::Terminated->value,
                'termination_date' => $terminatedOn,
                'termination_reason' => $reason,
            ])->save();

            $cancelled = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', LeaveStatus::Pending->value)
                ->where('start_date', '>', $terminatedOn)
                ->update(['status' => LeaveStatus::Cancelled->value]);

            $this->events->publish(new EmployeeTerminated($employee->id, $terminatedOn, $reason));
            $this->audit->record('hr.employee.terminated', 'hr_employee', $employee->id, [
                'after' => ['termination_date' => $terminatedOn, 'termination_reason' => $reason],
            ], ['cancelled_leave_requests' => $cancelled]);

            return $employee;
        });
    }
}
