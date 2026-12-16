<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure\Stock;

use Afree\Inventory\Application\Adjustments\StockMovements;
use Afree\Inventory\Application\Movements\RecordStockMovement;
use Afree\Inventory\Domain\MovementType;
use Afree\Inventory\Domain\Quantity;

/**
 * Records the difference of a validated physical inventory through the
 * movement service (Maeva's part).
 *
 * RecordStockMovement only accepts positive quantities for now, so a missing
 * quantity becomes an "out" movement and a surplus an "in" movement, both
 * linked to the adjustment by source_type / source_id. To switch to the
 * "adjustment" type once negative adjustments are supported.
 */
final class AdjustmentMovements implements StockMovements
{
    public const string SOURCE_TYPE = 'inventory.adjustment';

    public function __construct(private readonly RecordStockMovement $movements) {}

    public function recordAdjustment(string $productId, string $warehouseId, string $signedQuantity, string $adjustmentId, ?string $userId): void
    {
        $difference = Quantity::of($signedQuantity);

        if ($difference->isZero()) {
            return;
        }

        $this->movements->handle(
            $productId,
            $warehouseId,
            $difference->isNegative() ? MovementType::Out : MovementType::In,
            ltrim($difference->format(), '-'),
            self::SOURCE_TYPE,
            $adjustmentId,
            $userId,
        );
    }
}
