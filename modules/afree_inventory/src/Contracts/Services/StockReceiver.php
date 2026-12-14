<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Services;

use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;

/**
 * Port d'écriture : ce qu'un autre module demande à afree_inventory de faire du stock.
 *
 * L'appelant n'écrit jamais dans les tables de stock lui-même. Il appelle cette interface
 * dans sa propre transaction quand l'effet doit être atomique avec sa décision, ou il
 * publie un événement quand la décision peut attendre (ADR 0005).
 *
 * startTracking() et stopTracking() sont idempotents : un appel répété laisse le même état.
 * issue() et receive() écrivent un mouvement par appel : ils ne dédupliquent pas.
 * L'appelant ne doit pas rejouer un même appel (il s'appuie sur sa clé d'idempotence
 * d'événement, comme Idempotency pour les listeners).
 *
 * @since 0.1
 */
interface StockReceiver
{
    /** Démarre le suivi de stock d'un produit stockable. Sans effet s'il est déjà suivi. */
    public function startTracking(string $productId): void;

    /** Arrête le suivi : le produit n'est plus proposé à la vente. Le stock existant est gardé. */
    public function stopTracking(string $productId, string $reason): void;

    /**
     * Enregistre une sortie de stock (vente, perte, transfert sortant).
     *
     * @throws InsufficientStock
     */
    public function issue(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void;

    /** Enregistre une entrée de stock (réception d'achat, retour, transfert entrant, ajustement positif). */
    public function receive(StockLine $line, string $sourceType, string $sourceId, ?string $actorId = null): void;
}
