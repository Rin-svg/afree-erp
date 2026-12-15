<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

final class EmployeeNotFound extends \DomainException
{
    public static function withId(string $employeeId): self
    {
        return new self("Employé {$employeeId} introuvable.");
    }
}
