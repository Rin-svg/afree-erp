<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Services;

use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;

/**
 * Lecture des produits par les autres modules (sales, purchase, inventory, crm).
 * Les résultats sont limités à l'organisation courante.
 *
 * @since 0.1
 */
interface ProductQuery
{
    /** @throws ProductNotFound */
    public function getById(string $productId): ProductSummary;

    public function findBySku(string $sku): ?ProductSummary;

    /** Sert à vérifier une référence logique (ex. sales_order_lines.product_id) avant écriture. */
    public function exists(string $productId): bool;

    /**
     * Les identifiants inconnus sont ignorés.
     *
     * @param  list<string>  $productIds
     * @return list<ProductSummary>
     */
    public function getByIds(array $productIds): array;

    /**
     * Recherche par SKU ou par nom, sans tenir compte de la casse.
     *
     * @return list<ProductSummary>
     */
    public function search(?string $term, int $limit = 25): array;
}
