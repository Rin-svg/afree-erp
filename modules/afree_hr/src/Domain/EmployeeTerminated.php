<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** L'employé a quitté l'entreprise : son dossier est en lecture seule. */
final class EmployeeTerminated extends \DomainException
{
    public static function withId(string $employeeId): self
    {
        return new self("L'employé {$employeeId} a quitté l'entreprise : son dossier ne peut plus être modifié.");
    }
}
