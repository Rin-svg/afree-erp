<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Exceptions;

use Afree\Base\Contracts\Http\ProvidesProblemDetails;
use DomainException;

/** @since 0.1 */
final class ProductNotFound extends DomainException implements ProvidesProblemDetails
{
    public static function withId(string $productId): self
    {
        return new self("Produit {$productId} introuvable.");
    }

    public function problemStatus(): int
    {
        return 404;
    }

    public function problemType(): string
    {
        return 'catalog-product-not-found';
    }

    public function problemTitle(): string
    {
        return 'Produit introuvable.';
    }

    public function problemExtensions(): array
    {
        return [];
    }
}
