<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Exceptions;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use DomainException;

/**
 * Levée quand on demande le prix d'un produit archivé.
 * Elle est dans Contracts pour que sales, purchase et crm puissent l'attraper.
 *
 * @since 0.1
 */
final class ProductNotSellable extends DomainException implements ProvidesProblemDetails
{
    public static function becauseArchived(string $productId): self
    {
        return new self("Le produit {$productId} est archivé et ne peut plus être vendu.");
    }

    public function problemStatus(): int
    {
        return 409;
    }

    public function problemType(): string
    {
        return 'catalog-product-not-sellable';
    }

    public function problemTitle(): string
    {
        return 'Produit non vendable.';
    }

    public function problemExtensions(): array
    {
        return [];
    }
}
