<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

final class LeaveTypeInvalid extends \DomainException
{
    public static function codeTaken(string $code): self
    {
        return new self("Le code de congé {$code} est déjà utilisé.");
    }
}
