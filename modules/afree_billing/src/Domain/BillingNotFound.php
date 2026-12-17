<?php

declare(strict_types=1);

namespace Afree\Billing\Domain;

/** The record does not exist in the current organization. */
final class BillingNotFound extends \DomainException
{
    public static function order(string $orderId): self
    {
        return new self("Commande d'achat {$orderId} introuvable.");
    }

    public static function line(string $lineId): self
    {
        return new self("Ligne de commande {$lineId} introuvable.");
    }

    public static function receipt(string $receiptId): self
    {
        return new self("Bon de réception {$receiptId} introuvable.");
    }

    public static function invoice(string $invoiceId): self
    {
        return new self("Facture {$invoiceId} introuvable.");
    }
}
