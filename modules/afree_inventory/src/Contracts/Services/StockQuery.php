<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Services;

use Afree\Inventory\Contracts\Dto\StockLevelSummary;

/**
 * Lecture du stock par les autres modules (sales, purchase, crm).
 * Les résultats sont limités à l'organisation courante.
 *
 * Contrat possédé par afree_inventory : les autres modules l'importent, aucun ne le redéfinit.
 *
 * @since 0.1
 */
interface StockQuery
{
    /**
     * Niveau de stock d'un produit dans un entrepôt donné.
     * Retourne null si le produit n'est pas suivi dans cet entrepôt.
     */
    public function levelOf(string $productId, string $warehouseId): ?StockLevelSummary;

    /**
     * Tous les niveaux de stock d'un produit, un par entrepôt actif.
     *
     * @return list<StockLevelSummary> triés par entrepôt
     */
    public function levelsOf(string $productId): array;

    /**
     * Quantité disponible d'un produit, tous entrepôts actifs confondus.
     * Retourne "0.000" quand le produit n'est pas suivi.
     */
    public function availableQuantity(string $productId): string;
}
