<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

/** Les données d'un employé ne respectent pas une règle de gestion. */
final class EmployeeInvalid extends \DomainException
{
    public static function matriculeTaken(string $matricule): self
    {
        return new self("Le matricule {$matricule} est déjà utilisé.");
    }

    public static function terminationBeforeHire(): self
    {
        return new self('La date de sortie ne peut pas être avant la date d\'embauche.');
    }
}
