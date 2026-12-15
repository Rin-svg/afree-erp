<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Domain\Enums\EmployeeStatus;
use Afree\Hr\Domain\HrException;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class UpdateEmployee
{
    private const FIELDS = [
        'first_name', 'last_name', 'email', 'phone', 'national_id', 'birth_on',
        'department_id', 'manager_id', 'job_position_id', 'user_id',
    ];

    public function __construct(private readonly HrAuthorizer $auth, private readonly HrAudit $audit)
    {
    }

    /** @param array<string, mixed> $data */
    public function handle(string $employeeId, array $data): Employee
    {
        $this->auth->authorize('hr.employee.update');

        return DB::transaction(function () use ($employeeId, $data): Employee {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employeeId);
            if ($employee->status === EmployeeStatus::Terminated) {
                throw HrException::alreadyTerminated();
            }

            $employee->fill(Arr::only($data, self::FIELDS) + ['updated_by' => EventSupport::actorId()])->save();
            $this->audit->record('hr.employee.updated', ['employee_id' => $employee->id, 'fields' => array_keys(Arr::only($data, self::FIELDS))]);

            return $employee;
        });
    }
}
