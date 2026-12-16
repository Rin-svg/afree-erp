<?php

declare(strict_types=1);

namespace Afree\Sales\Domain;

/** A business rule of the sales module was not respected (HTTP 422). */
final class SalesInvalid extends \DomainException
{
    public static function missingCustomer(): self
    {
        return new self('Le client est obligatoire.');
    }

    public static function unknownCustomer(string $customerId): self
    {
        return new self("Client inconnu dans l'organisation : {$customerId}.");
    }

    public static function archivedCustomer(string $customerId): self
    {
        return new self("Le partenaire {$customerId} est archivé : il ne peut pas commander.");
    }

    public static function customerIsNotCustomer(string $customerId): self
    {
        return new self("Le partenaire {$customerId} n'a pas le rôle client.");
    }

    public static function missingProduct(): self
    {
        return new self('Le produit est obligatoire.');
    }

    public static function unknownProduct(string $productId): self
    {
        return new self("Produit inconnu dans le catalogue : {$productId}.");
    }

    public static function archivedProduct(string $productId): self
    {
        return new self("Le produit {$productId} est archivé : il ne peut pas être vendu.");
    }

    public static function invalidAmount(string $reason): self
    {
        return new self("Montant invalide : {$reason}");
    }

    public static function invalidQuantity(string $reason): self
    {
        return new self("Quantité invalide : {$reason}");
    }

    public static function invalidTaxRate(string $rate): self
    {
        return new self("Taux de TVA invalide : {$rate}.");
    }

    public static function currencyMismatch(string $productCurrency, string $documentCurrency): self
    {
        return new self("Le produit est vendu en {$productCurrency} : la devise du document {$documentCurrency} ne correspond pas.");
    }

    public static function noLines(): self
    {
        return new self('Le document doit contenir au moins une ligne.');
    }

    public static function missingWarehouse(string $productName): self
    {
        return new self("L'entrepôt est obligatoire pour le produit stockable « {$productName} ».");
    }

    public static function overDelivery(string $lineId): self
    {
        return new self("La quantité livrée dépasse la quantité restante de la ligne {$lineId}.");
    }
}
