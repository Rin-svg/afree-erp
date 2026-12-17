<?php

declare(strict_types=1);

namespace Afree\Billing\Domain;

/** The billing order is not in a status that allows the requested action. */
final class BillingConflict extends \DomainException
{
    public static function order(string $orderId, string $status, string $action): self
    {
        return new self("La commande d'achat {$orderId} est au statut « {$status} » : action « {$action} » impossible.");
    }

    public static function alreadyReceived(string $orderId): self
    {
        return new self("La commande d'achat {$orderId} a déjà reçu des marchandises : elle ne peut pas être annulée.");
    }

    public static function invoice(string $invoiceId, string $status, string $action): self
    {
        return new self("La facture {$invoiceId} est au statut « {$status} » : action « {$action} » impossible.");
    }
}
