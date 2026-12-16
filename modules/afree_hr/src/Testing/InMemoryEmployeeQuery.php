<?php

declare(strict_types=1);

namespace Afree\Hr\Testing;

use Afree\Hr\Contracts\Dto\EmployeeSummary;
use Afree\Hr\Contracts\Services\EmployeeQuery;

/** Faux du contrat EmployeeQuery, pour les tests des modules consommateurs. */
final class InMemoryEmployeeQuery implements EmployeeQuery
{
    /** @var array<string, EmployeeSummary> */
    private array $employees = [];

    public function add(EmployeeSummary $employee): void
    {
        $this->employees[$employee->id] = $employee;
    }

    public function findById(string $employeeId): ?EmployeeSummary
    {
        return $this->employees[$employeeId] ?? null;
    }

    public function findByUserId(string $userId): ?EmployeeSummary
    {
        foreach ($this->employees as $employee) {
            if ($employee->userId === $userId) {
                return $employee;
            }
        }

        return null;
    }

    public function exists(string $employeeId): bool
    {
        return isset($this->employees[$employeeId]);
    }
}
