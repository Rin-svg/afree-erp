<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Dto;

/**
 * Vue publique d'un niveau de stock : une ligne par couple produit + entrepôt.
 *
 * Les quantités sont des chaînes décimales à trois décimales ("40.000"), jamais des float.
 * `availableQuantity()` est la seule quantité utilisable par un autre module : c'est
 * le stock physique moins le stock déjà réservé.
 *
 * `warehouseCode` et `warehouseName` servent seulement à l'affichage (nom de
 * l'entrepôt dans la fiche produit). Ils sont facultatifs : un faux de test
 * peut les laisser à null, l'appelant retombe alors sur `warehouseId`.
 *
 * @since 0.1
 */
final readonly class StockLevelSummary
{
    public function __construct(
        public string $productId,
        public string $warehouseId,
        public string $quantityOnHand,
        public string $quantityReserved,
        public ?string $warehouseCode = null,
        public ?string $warehouseName = null,
    ) {}

    /** Stock physique moins stock réservé, jamais négatif. */
    public function availableQuantity(): string
    {
        $available = self::thousandths($this->quantityOnHand) - self::thousandths($this->quantityReserved);

        return self::format(max(0, $available));
    }

    public function isAvailable(): bool
    {
        return self::thousandths($this->quantityOnHand) > self::thousandths($this->quantityReserved);
    }

    /** "40.000" -> 40000. Entier, donc aucun arrondi flottant. */
    private static function thousandths(string $decimal): int
    {
        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $decimal, $matches) !== 1) {
            throw new \InvalidArgumentException("Quantité décimale invalide [{$decimal}].");
        }

        $fraction = str_pad($matches[3] ?? '', 3, '0');
        $thousandths = ((int) $matches[2]) * 1000 + (int) $fraction;

        return $matches[1] === '-' ? -$thousandths : $thousandths;
    }

    private static function format(int $thousandths): string
    {
        return intdiv($thousandths, 1000).'.'.str_pad((string) ($thousandths % 1000), 3, '0', STR_PAD_LEFT);
    }
}
