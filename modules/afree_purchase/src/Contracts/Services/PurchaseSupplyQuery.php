<?php

declare(strict_types=1);

namespace Afree\Purchase\Contracts\Services;

/**
 * Quantité achetée restant à recevoir, lue par afree_inventory pour le stock
 * prévisionnel. Une quantité par produit, en chaîne décimale à trois
 * décimales. Seules les commandes fournisseurs approuvées ou partiellement
 * reçues comptent.
 */
interface PurchaseSupplyQuery
{
    /**
     * @return array<string, string> product_id => quantité restant à recevoir
     */
    public function pendingByProduct(): array;
}
