<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

final class LeaveTypeNotFound extends \DomainException
{
    public static function withId(string $leaveTypeId): self
    {
        return new self("Type de congé {$leaveTypeId} introuvable.");
    }

    public static function inactive(string $code): self
    {
        return new self("Le type de congé {$code} n'est plus utilisé.");
    }
}
