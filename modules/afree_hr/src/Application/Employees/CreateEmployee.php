<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Hr\Contracts\Events\EmployeeCreated;
use Afree\Hr\Domain\EmployeeStatus;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Database\ConnectionInterface;

/**
 * Crée le dossier d'un employé. La ligne, l'événement et l'entrée d'audit
 * sont dans la même transaction : tout est enregistré, ou rien.
 */
final class CreateEmployee
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
        private readonly ManageEmployeeChildren $children,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Employee
    {
        return $this->database->transaction(function () use ($data): Employee {
            $matricule = strtoupper(trim((string) $data['matricule']));
            $this->employees->assertMatriculeFree($matricule);

            $employee = Employee::query()->create([
                ...array_intersect_key($data, array_flip(Employee::EDITABLE)),
                'matricule' => $matricule,
                'status' => EmployeeStatus::Active->value,
            ]);

            if (array_key_exists('children', $data) && is_array($data['children'])) {
                $this->children->replace($employee, $data['children']);
            }

            $this->events->publish(new EmployeeCreated(
                $employee->id,
                $employee->matricule,
                $employee->fullName(),
                $employee->job_title,
                $employee->department,
                Employee::day($employee->hire_date),
                $employee->contract_type,
            ));

            $this->audit->record('hr.employee.created', 'hr_employee', $employee->id, [
                'after' => [
                    ...$employee->only(Employee::EDITABLE),
                    'children' => $employee->children()->get()->map->toApiArray()->all(),
                ],
            ]);

            return $employee;
        });
    }
}
