<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Contracts\Events\EmployeeTerminated;
use Afree\Hr\Domain\Enums\ContractStatus;
use Afree\Hr\Domain\Enums\EmployeeStatus;
use Afree\Hr\Domain\Enums\LeaveStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\Contract;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Infrastructure\Models\LeaveRequest;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Support\Facades\DB;

final class TerminateEmployee
{
    public function __construct(private readonly HrAuthorizer $auth, private readonly HrAudit $audit)
    {
    }

    public function handle(string $employeeId, ?string $terminatedOn = null): Employee
    {
        $this->auth->authorize('hr.employee.terminate');

        return DB::transaction(function () use ($employeeId, $terminatedOn): Employee {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employeeId);
            if ($employee->status === EmployeeStatus::Terminated) {
                throw HrException::alreadyTerminated();
            }

            $date = $terminatedOn ?? date('Y-m-d');
            $employee->update([
                'status' => EmployeeStatus::Terminated,
                'terminated_on' => $date,
                'updated_by' => EventSupport::actorId(),
            ]);

            Contract::query()->where('employee_id', $employee->id)->where('status', ContractStatus::Active->value)
                ->update(['status' => ContractStatus::Ended->value, 'ends_on' => $date]);

            LeaveRequest::query()->where('employee_id', $employee->id)->where('status', LeaveStatus::Pending->value)
                ->update(['status' => LeaveStatus::Cancelled->value]);

            $this->audit->record('hr.employee.terminated', ['employee_id' => $employee->id, 'terminated_on' => $date]);

            EventSupport::publishAfterCommit(new EmployeeTerminated(
                EventSupport::id(), EventSupport::now(), (string) $employee->organization_id, EventSupport::correlationId(),
                $employee->id, $employee->user_id, $date,
            ));

            return $employee;
        });
    }
}
