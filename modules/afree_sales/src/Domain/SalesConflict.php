<?php

declare(strict_types=1);

namespace Afree\Sales\Domain;

/** The quote or order is not in a status that allows the requested action. */
final class SalesConflict extends \DomainException
{
    public static function quote(string $quoteId, string $status, string $action): self
    {
        return new self("Le devis {$quoteId} est au statut « {$status} » : action « {$action} » impossible.");
    }

    public static function order(string $orderId, string $status, string $action): self
    {
        return new self("La commande {$orderId} est au statut « {$status} » : action « {$action} » impossible.");
    }

    public static function alreadyConverted(string $quoteId): self
    {
        return new self("Le devis {$quoteId} a déjà été converti en commande.");
    }

    public static function alreadyDelivered(string $orderId): self
    {
        return new self("La commande {$orderId} a déjà des livraisons : elle ne peut pas être annulée.");
    }
}
