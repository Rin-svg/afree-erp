<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

use DateTimeImmutable;

/**
 * Demande de prix : pour quel produit, quelle quantité, quel client, à quelle date.
 * La quantité est une chaîne décimale ("5.000").
 *
 * @since 0.1
 */
final readonly class PriceResolutionRequest
{
    public function __construct(
        public string $productId,
        public string $quantity,
        public ?string $customerId = null,
        public ?string $currency = null,
        public ?DateTimeImmutable $at = null,
    ) {}
}
