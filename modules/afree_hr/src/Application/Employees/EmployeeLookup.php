<?php

declare(strict_types=1);

namespace Afree\Hr\Application\Employees;

use Afree\Hr\Domain\EmployeeInvalid;
use Afree\Hr\Domain\EmployeeNotFound;
use Afree\Hr\Domain\EmployeeTerminated;
use Afree\Hr\Infrastructure\Employee;

/** Retrouve un employé de l'organisation courante, ou lève une erreur métier. */
final class EmployeeLookup
{
    public function get(string $employeeId): Employee
    {
        $employee = Employee::query()->find($employeeId);

        if (! $employee instanceof Employee) {
            throw EmployeeNotFound::withId($employeeId);
        }

        return $employee;
    }

    /** Pour une écriture : le dossier doit encore être actif. */
    public function getActive(string $employeeId): Employee
    {
        $employee = $this->get($employeeId);

        if (! $employee->isActive()) {
            throw EmployeeTerminated::withId($employeeId);
        }

        return $employee;
    }

    public function assertMatriculeFree(string $matricule, ?string $exceptId = null): void
    {
        $taken = Employee::query()
            ->where('matricule', $matricule)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($taken) {
            throw EmployeeInvalid::matriculeTaken($matricule);
        }
    }
}
