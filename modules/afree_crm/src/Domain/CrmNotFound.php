<?php

declare(strict_types=1);

namespace Afree\Crm\Domain;

/** The record does not exist in the current organization. */
final class CrmNotFound extends \DomainException
{
    public static function lead(string $leadId): self
    {
        return new self("Prospect {$leadId} introuvable.");
    }

    public static function opportunity(string $opportunityId): self
    {
        return new self("Opportunité {$opportunityId} introuvable.");
    }

    public static function activity(string $activityId): self
    {
        return new self("Activité {$activityId} introuvable.");
    }
}
