<?php

declare(strict_types=1);

namespace Afree\Billing\Domain;

/** The submitted billing data breaks a business rule. */
final class BillingInvalid extends \DomainException
{
    public static function missingSupplier(): self
    {
        return new self("Le fournisseur de la commande d'achat est obligatoire.");
    }

    public static function unknownSupplier(string $supplierId): self
    {
        return new self("Le fournisseur {$supplierId} n'existe pas dans votre organisation.");
    }

    public static function archivedSupplier(string $supplierId): self
    {
        return new self("Le fournisseur {$supplierId} est archivé : il ne peut pas recevoir de commande.");
    }

    public static function supplierIsNotSupplier(string $supplierId): self
    {
        return new self("Le partenaire {$supplierId} n'est pas un fournisseur.");
    }

    public static function missingProduct(): self
    {
        return new self('Le produit de la ligne est obligatoire.');
    }

    public static function unknownProduct(string $productId): self
    {
        return new self("Le produit {$productId} n'existe pas dans votre organisation.");
    }

    public static function archivedProduct(string $productId): self
    {
        return new self("Le produit {$productId} est archivé : il ne peut pas être commandé.");
    }

    public static function invalidQuantity(string $reason): self
    {
        return new self("Quantité invalide : {$reason}");
    }

    public static function invalidAmount(string $reason): self
    {
        return new self("Montant invalide : {$reason}");
    }

    public static function noLines(): self
    {
        return new self("Une commande d'achat doit contenir au moins une ligne pour être soumise.");
    }

    public static function missingRejectionReason(): self
    {
        return new self('Le motif de refus est obligatoire.');
    }

    public static function unknownOrderLine(string $lineId): self
    {
        return new self("La ligne {$lineId} n'appartient pas à cette commande d'achat.");
    }

    public static function duplicateReceiptLine(string $lineId): self
    {
        return new self("La ligne {$lineId} apparaît plusieurs fois dans la réception.");
    }

    public static function nothingToReceive(): self
    {
        return new self('Une réception doit contenir au moins une ligne.');
    }

    public static function exceedsRemaining(string $lineId, string $remaining): self
    {
        return new self("La quantité reçue dépasse le reste à recevoir ({$remaining}) pour la ligne {$lineId}.");
    }

    public static function invoiceSourceUnavailable(string $orderId): self
    {
        return new self("La commande {$orderId} n'est pas disponible pour la facturation.");
    }

    public static function invoiceAlreadyExists(string $orderId): self
    {
        return new self("Une facture existe déjà pour la commande {$orderId}.");
    }

    public static function paymentExceedsBalance(string $remaining): self
    {
        return new self("Le paiement dépasse le solde restant de {$remaining}.");
    }

    public static function invoiceMissingLines(): self
    {
        return new self('Une facture doit contenir au moins une ligne avant sa validation.');
    }
}
