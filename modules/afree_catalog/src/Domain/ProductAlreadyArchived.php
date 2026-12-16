<?php

declare(strict_types=1);

namespace Afree\Catalog\Domain;

use DomainException;

/** An archived product is read-only (409). */
final class ProductAlreadyArchived extends DomainException
{
    public static function withSku(string $sku): self
    {
        return new self("Le produit {$sku} est archivé : il ne peut plus être modifié.");
    }
}
