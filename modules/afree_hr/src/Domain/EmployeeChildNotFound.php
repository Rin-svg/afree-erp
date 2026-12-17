<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** L'enfant demandé n'appartient pas à ce dossier employé. */
final class EmployeeChildNotFound extends \DomainException
{
    public static function withId(string $childId): self
    {
        return new self("Enfant {$childId} introuvable pour cet employé.");
    }
}
