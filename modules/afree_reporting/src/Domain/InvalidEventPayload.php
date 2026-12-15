<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

/**
 * Un événement reçu n'a pas le format attendu (voir docs/events.md).
 * Le relais de l'outbox enregistre l'échec et réessaiera plus tard.
 */
final class InvalidEventPayload extends \DomainException
{
    public static function missing(string $event, string $field): self
    {
        return new self("Événement [{$event}] : le champ [{$field}] est manquant ou invalide.");
    }
}
