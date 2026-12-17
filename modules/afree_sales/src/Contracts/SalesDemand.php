<?php

declare(strict_types=1);

namespace Afree\Sales\Contracts;

/**
 * Demande client restant à livrer, lue par afree_inventory pour le stock
 * prévisionnel. Une quantité par produit, en chaîne décimale à trois
 * décimales ("3.000"). Seules les commandes validées ou partiellement
 * livrées comptent.
 */
interface SalesDemand
{
    /**
     * @return array<string, string> product_id => quantité restant à livrer
     */
    public function pendingByProduct(): array;
}
