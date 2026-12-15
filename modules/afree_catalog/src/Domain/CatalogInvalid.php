<?php

declare(strict_types=1);

namespace Afree\Catalog\Domain;

use DomainException;

/** A business rule of the catalogue is broken; shown to the user as a validation error (422). */
final class CatalogInvalid extends DomainException
{
    public function __construct(
        string $message,
        public readonly string $field,
    ) {
        parent::__construct($message);
    }

    public static function duplicateSku(string $sku): self
    {
        return new self("La référence (SKU) « {$sku} » existe déjà.", 'sku');
    }

    public static function unknownUnit(): self
    {
        return new self('Unité de mesure introuvable.', 'unit_id');
    }

    public static function unknownTaxRate(): self
    {
        return new self('Taux de TVA introuvable.', 'tax_rate_id');
    }

    public static function unknownCategory(): self
    {
        return new self('Catégorie introuvable.', 'category_id');
    }

    public static function unknownParentProduct(): self
    {
        return new self('Produit parent introuvable.', 'parent_product_id');
    }

    public static function variantOfVariant(): self
    {
        return new self('Une variante ne peut pas avoir elle-même de variantes.', 'parent_product_id');
    }

    public static function categoryCycle(): self
    {
        return new self('Une catégorie ne peut pas être rangée dans l\'une de ses sous-catégories.', 'parent_id');
    }

    public static function duplicateCategory(string $name): self
    {
        return new self("La catégorie « {$name} » existe déjà à cet endroit.", 'name');
    }

    public static function duplicateCode(string $code): self
    {
        return new self("Le code « {$code} » existe déjà.", 'code');
    }

    public static function currencyMismatch(string $expected): self
    {
        return new self("La devise doit être {$expected}.", 'currency');
    }

    public static function invalidPeriod(): self
    {
        return new self('La date de fin doit être postérieure ou égale à la date de début.', 'ends_on');
    }

    public static function promotionWithoutTarget(): self
    {
        return new self('Choisissez un produit ou une catégorie pour la promotion.', 'product_id');
    }

    public static function compareCount(int $minimum, int $maximum): self
    {
        return new self("Choisissez entre {$minimum} et {$maximum} produits à comparer.", 'products');
    }

    public static function invalidCsvHeader(): self
    {
        return new self('L\'en-tête du fichier doit contenir au moins : sku, name, type, unit, tax, sale_price.', 'file');
    }

    public static function tooManyRows(int $maximum): self
    {
        return new self("Le fichier dépasse {$maximum} lignes.", 'file');
    }
}
