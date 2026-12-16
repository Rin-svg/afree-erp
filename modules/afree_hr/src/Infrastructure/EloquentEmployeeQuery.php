<?php

declare(strict_types=1);

namespace Afree\Hr\Infrastructure;

use Afree\Hr\Contracts\Dto\EmployeeSummary;
use Afree\Hr\Contracts\Services\EmployeeQuery;
use Afree\Hr\Infrastructure\Models\Employee;

final class EloquentEmployeeQuery implements EmployeeQuery
{
    public function findById(string $employeeId): ?EmployeeSummary
    {
        return $this->toSummary(Employee::query()->find($employeeId));
    }

    public function findByUserId(string $userId): ?EmployeeSummary
    {
        return $this->toSummary(Employee::query()->where('user_id', $userId)->first());
    }

    public function exists(string $employeeId): bool
    {
        return Employee::query()->whereKey($employeeId)->exists();
    }

    private function toSummary(?Employee $e): ?EmployeeSummary
    {
        if ($e === null) {
            return null;
        }

        return new EmployeeSummary(
            id: $e->id,
            reference: $e->reference,
            fullName: $e->fullName(),
            email: $e->email,
            departmentId: $e->department_id,
            managerId: $e->manager_id,
            userId: $e->user_id,
            status: $e->status->value,
        );
    }
}
