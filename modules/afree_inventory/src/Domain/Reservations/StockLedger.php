<?php

declare(strict_types=1);

namespace Afree\Inventory\Domain\Reservations;

/**
 * Accès aux niveaux de stock, interne au module afree_inventory.
 *
 * Le verrou porte sur la ligne de stock (entrepôt + produit) : c'est la
 * ressource partagée par toutes les demandes de réservation, donc deux
 * commandes concurrentes ne peuvent pas consommer la même quantité
 * disponible. Colonnes attendues de la table des niveaux de stock :
 * inventory_stock_levels(organization_id, warehouse_id, product_id,
 * quantity_on_hand, quantity_reserved).
 */
interface StockLedger
{
    /**
     * Verrouille la ligne de stock et renvoie la quantité disponible
     * (en stock moins déjà réservé). Un produit inconnu renvoie zéro.
     */
    public function lockAvailable(string $warehouseId, string $productId): Quantity;

    /** Réserve (augmente la quantité réservée) sur la ligne déjà verrouillée. */
    public function hold(string $warehouseId, string $productId, Quantity $quantity): void;

    /** Libère une réservation confirmée. */
    public function release(string $warehouseId, string $productId, Quantity $quantity): void;
}
