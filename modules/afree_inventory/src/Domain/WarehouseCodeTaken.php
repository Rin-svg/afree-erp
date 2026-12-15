<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain;

use DomainException;

/**
 * Another active warehouse of the organization already uses this code.
 */
final class WarehouseCodeTaken extends DomainException
{
    public static function forCode(string $code): self
    {
        return new self("Le code d'entrepôt [{$code}] est déjà utilisé.");
    }
}
