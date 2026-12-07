<?php

declare(strict_types=1);

namespace Afree\Partners\Domain;

/** An archived partner is read-only: no new contact or address. */
final class PartnerArchived extends \DomainException
{
    public static function withId(string $partnerId): self
    {
        return new self("Le partenaire {$partnerId} est archivé : ses contacts et adresses ne peuvent plus être modifiés.");
    }
}
