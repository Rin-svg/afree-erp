<?php

declare(strict_types=1);

namespace Afree\Sales\Domain;

/** A quote, order, line or delivery does not exist in the current organization. */
final class SalesNotFound extends \DomainException
{
    public static function quote(string $quoteId): self
    {
        return new self("Devis introuvable : {$quoteId}.");
    }

    public static function order(string $orderId): self
    {
        return new self("Commande introuvable : {$orderId}.");
    }

    public static function line(string $lineId): self
    {
        return new self("Ligne introuvable : {$lineId}.");
    }

    public static function delivery(string $deliveryId): self
    {
        return new self("Bon de livraison introuvable : {$deliveryId}.");
    }
}
