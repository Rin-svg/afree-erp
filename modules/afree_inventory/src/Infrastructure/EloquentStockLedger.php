<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Illuminate\Database\ConnectionInterface;
use RuntimeException;

/**
 * Implémentation des niveaux de stock.
 *
 * lockForUpdate() sérialise les demandes sur une même ligne de stock : le
 * second appelant attend la fin de la transaction du premier, puis lit la
 * quantité réservée à jour. C'est ce qui empêche la double réservation.
 */
final class EloquentStockLedger implements StockLedger
{
    private const string TABLE = 'inventory_stock_levels';

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organizations,
    ) {}

    public function lockAvailable(string $warehouseId, string $productId): Quantity
    {
        $row = $this->database->table(self::TABLE)
            ->where('organization_id', $this->organizations->require())
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($row === null) {
            return Quantity::zero();
        }

        $onHand = Quantity::fromDecimal((string) $row->quantity_on_hand);
        $reserved = Quantity::fromDecimal((string) $row->quantity_reserved);

        return $onHand->greaterThanOrEqualTo($reserved)
            ? $onHand->minus($reserved)
            : Quantity::zero();
    }

    public function hold(string $warehouseId, string $productId, Quantity $quantity): void
    {
        $this->apply($warehouseId, $productId, $quantity);
    }

    public function release(string $warehouseId, string $productId, Quantity $quantity): void
    {
        $this->apply($warehouseId, $productId, $quantity, subtract: true);
    }

    private function apply(string $warehouseId, string $productId, Quantity $quantity, bool $subtract = false): void
    {
        // Les valeurs viennent de Quantity : uniquement des chiffres et un
        // point, donc l'expression SQL ne peut pas être injectée.
        $operator = $subtract ? '-' : '+';
        $expression = 'quantity_reserved '.$operator.' '.$quantity->toDecimal();

        $updated = $this->database->table(self::TABLE)
            ->where('organization_id', $this->organizations->require())
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->update(['quantity_reserved' => $this->database->raw($expression)]);

        if ($updated === 0) {
            throw new RuntimeException(
                "Aucune ligne de stock pour l'entrepôt {$warehouseId} et le produit {$productId}.",
            );
        }
    }
}
