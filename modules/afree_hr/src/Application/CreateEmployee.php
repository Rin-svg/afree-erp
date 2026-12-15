<?php

declare(strict_types=1);

namespace Afree\Hr\Application;

use Afree\Hr\Contracts\Events\EmployeeCreated;
use Afree\Hr\Domain\Enums\EmployeeStatus;
use Afree\Hr\Infrastructure\Models\Employee;
use Afree\Hr\Infrastructure\Models\LeaveBalance;
use Afree\Hr\Infrastructure\Models\LeaveType;
use Afree\Hr\Security\HrAudit;
use Afree\Hr\Security\HrAuthorizer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateEmployee
{
    private const FIELDS = [
        'first_name', 'last_name', 'email', 'phone', 'national_id', 'birth_on', 'hired_on',
        'department_id', 'manager_id', 'job_position_id', 'user_id',
    ];

    public function __construct(private readonly HrAuthorizer $auth, private readonly HrAudit $audit)
    {
    }

    /** @param array<string, mixed> $data */
    public function handle(array $data): Employee
    {
        $this->auth->authorize('hr.employee.create');

        return DB::transaction(function () use ($data): Employee {
            $year = (int) date('Y');
            // Numéro métier EMP-AAAA-0001 (à remplacer par SequenceGenerator du socle quand il est disponible).
            $next = Employee::withTrashed()->whereYear('created_at', $year)->count() + 1;

            $employee = Employee::create(Arr::only($data, self::FIELDS) + [
                'reference' => sprintf('EMP-%d-%04d', $year, $next),
                'status' => EmployeeStatus::Active,
                'created_by' => EventSupport::actorId(),
            ]);

            // Soldes de congés de l'année pour chaque type décompté.
            LeaveType::query()->where('days_per_year', '>', 0)->get()->each(
                static fn (LeaveType $type) => LeaveBalance::create([
                    'organization_id' => $employee->organization_id,
                    'employee_id' => $employee->id,
                    'leave_type_id' => $type->id,
                    'year' => $year,
                    'allocated' => $type->days_per_year,
                    'used' => 0,
                    'created_by' => EventSupport::actorId(),
                ])
            );

            $this->audit->record('hr.employee.created', ['employee_id' => $employee->id]);

            EventSupport::publishAfterCommit(new EmployeeCreated(
                EventSupport::id(), EventSupport::now(), (string) $employee->organization_id, EventSupport::correlationId(),
                $employee->id, $employee->fullName(), $employee->department_id, $employee->hired_on->toDateString(),
            ));

            return $employee;
        });
    }
}
