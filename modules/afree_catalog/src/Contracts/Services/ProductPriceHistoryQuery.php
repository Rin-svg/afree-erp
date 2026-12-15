<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use DateTimeImmutable;

/**
 * Évolution du prix de vente standard d'un produit, limitée à l'organisation courante.
 * La première entrée est le prix fixé à la création (oldSalePrice = null).
 *
 * @since 0.1
 */
interface ProductPriceHistoryQuery
{
    /** @return list<PriceChangeSummary> du plus ancien au plus récent */
    public function priceChangesOfProduct(string $productId): array;

    /** Prix de vente standard en vigueur à cette date, ou null si le produit n'existait pas encore. */
    public function salePriceAt(string $productId, DateTimeImmutable $date): ?string;
}
