<?php

declare(strict_types=1);

namespace Afree\Partners\Domain;

final class PartnerNotFound extends \DomainException
{
    public static function withId(string $partnerId): self
    {
        return new self("Partenaire {$partnerId} introuvable.");
    }
}
