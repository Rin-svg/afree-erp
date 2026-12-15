<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Adjustments;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\AdjustmentClosed;
use Afree\Inventory\Domain\AdjustmentStatus;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\Adjustment;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Validates a physical inventory:
 *
 * 1. for each counted product, reads the book quantity at this moment;
 * 2. difference = counted - book;
 * 3. every non-zero difference becomes one adjustment movement, so that the
 *    stock on hand equals what was counted;
 * 4. the adjustment is closed and can never be validated twice.
 *
 * Everything happens in one transaction: if one movement fails, nothing is kept.
 */
final class ValidateAdjustment
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly StockLevels $stockLevels,
        private readonly StockMovements $stockMovements,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $adjustmentId, ?string $userId): Adjustment
    {
        return $this->database->transaction(function () use ($adjustmentId, $userId): Adjustment {
            // The lock stops two people from validating the same inventory at the same time.
            /** @var Adjustment $adjustment */
            $adjustment = Adjustment::query()->lockForUpdate()->findOrFail($adjustmentId);

            if ($adjustment->status !== AdjustmentStatus::Draft) {
                throw AdjustmentClosed::because($adjustment->status);
            }

            $movements = 0;

            foreach ($adjustment->lines as $line) {
                $expected = Quantity::of($this->stockLevels->quantityOnHand($line->product_id, $adjustment->warehouse_id));
                $difference = Quantity::of((string) $line->counted_quantity)->minus($expected);

                $line->update([
                    'expected_quantity' => $expected->format(),
                    'difference' => $difference->format(),
                ]);

                if (! $difference->isZero()) {
                    $this->stockMovements->recordAdjustment(
                        $line->product_id,
                        $adjustment->warehouse_id,
                        $difference->format(),
                        $adjustment->id,
                        $userId,
                    );
                    $movements++;
                }
            }

            $adjustment->update([
                'status' => AdjustmentStatus::Validated,
                'validated_at' => Carbon::now(),
                'validated_by' => $userId,
            ]);

            $this->audit->record('inventory.adjustment.validated', 'inventory_adjustments', $adjustment->id, [
                'after' => ['status' => AdjustmentStatus::Validated->value, 'movements' => $movements],
            ]);

            return $adjustment->load('lines');
        });
    }
}
