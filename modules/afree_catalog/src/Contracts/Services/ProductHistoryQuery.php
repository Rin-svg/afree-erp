<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;

/**
 * Historique d'un produit (création, modifications, prix, archivage), limité à l'organisation courante.
 *
 * @since 0.1
 */
interface ProductHistoryQuery
{
    /** @return list<ProductHistoryEntry> du plus récent au plus ancien */
    public function historyOfProduct(string $productId, int $limit = 50): array;
}
