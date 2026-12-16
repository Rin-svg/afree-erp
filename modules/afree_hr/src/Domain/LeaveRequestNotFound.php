<?php

declare(strict_types=1);

namespace Afree\Hr\Domain;

final class LeaveRequestNotFound extends \DomainException
{
    public static function withId(string $leaveRequestId): self
    {
        return new self("Demande de congé {$leaveRequestId} introuvable.");
    }
}
