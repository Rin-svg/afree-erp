<?php

declare(strict_types=1);

namespace Afree\Hr\Contracts\Services;

use Afree\Hr\Contracts\Dto\EmployeeSummary;

/** @since 1.0 */
interface EmployeeQuery
{
    public function findById(string $employeeId): ?EmployeeSummary;

    public function findByUserId(string $userId): ?EmployeeSummary;

    public function exists(string $employeeId): bool;
}
