<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Hr\Contracts\Events\EmployeeUpdated;
use Afree\Hr\Infrastructure\Employee;
use Illuminate\Database\ConnectionInterface;

/** Modifie un dossier actif. Rien n'est publié si aucun champ ne change. */
final class UpdateEmployee
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly EmployeeLookup $employees,
        private readonly ManageEmployeeChildren $children,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $employeeId, array $data): Employee
    {
        return $this->database->transaction(function () use ($employeeId, $data): Employee {
            $employee = $this->employees->getActive($employeeId);
            $changes = array_intersect_key($data, array_flip(Employee::EDITABLE));

            if (isset($changes['matricule'])) {
                $changes['matricule'] = strtoupper(trim((string) $changes['matricule']));
                $this->employees->assertMatriculeFree($changes['matricule'], $employee->id);
            }

            $before = $employee->only(array_keys($changes));
            $employee->fill($changes);
            $changed = array_keys($employee->getDirty());

            if ($changed !== []) {
                $employee->save();
            }

            $childrenChanged = false;
            if (array_key_exists('children', $data)) {
                $children = is_array($data['children']) ? $data['children'] : [];
                $childrenChanged = $this->children->replace($employee, $children);
            }

            if ($changed === [] && ! $childrenChanged) {
                return $employee;
            }

            if ($childrenChanged) {
                $changed[] = 'children';
            }

            $this->events->publish(new EmployeeUpdated($employee->id, array_values($changed)));
            $this->audit->record('hr.employee.updated', 'hr_employee', $employee->id, [
                'before' => array_intersect_key($before, array_flip($changed)),
                'after' => $employee->only($changed),
            ]);

            return $employee;
        });
    }
}
