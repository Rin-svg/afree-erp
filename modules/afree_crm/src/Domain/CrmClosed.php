<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/** A converted or disqualified lead, or a won or lost opportunity, is read-only. */
final class CrmClosed extends \DomainException
{
    public static function lead(string $leadId, string $status): self
    {
        return new self("Le prospect {$leadId} est clos (statut « {$status} ») : il ne peut plus être modifié.");
    }

    public static function opportunity(string $opportunityId, string $stage): self
    {
        return new self("L'opportunité {$opportunityId} est close (étape « {$stage} ») : elle ne peut plus être modifiée.");
    }
}
