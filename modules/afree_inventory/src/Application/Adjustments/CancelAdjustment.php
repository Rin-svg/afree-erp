<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Adjustments;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\AdjustmentClosed;
use Afree\Inventory\Domain\AdjustmentStatus;
use Afree\Inventory\Infrastructure\Models\Adjustment;
use Illuminate\Database\ConnectionInterface;

/**
 * Cancels a draft adjustment: the count is kept for history, stock is untouched.
 */
final class CancelAdjustment
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $adjustmentId): Adjustment
    {
        return $this->database->transaction(function () use ($adjustmentId): Adjustment {
            /** @var Adjustment $adjustment */
            $adjustment = Adjustment::query()->lockForUpdate()->findOrFail($adjustmentId);

            if ($adjustment->status !== AdjustmentStatus::Draft) {
                throw AdjustmentClosed::because($adjustment->status);
            }

            $adjustment->update(['status' => AdjustmentStatus::Cancelled]);

            $this->audit->record('inventory.adjustment.cancelled', 'inventory_adjustments', $adjustment->id, [
                'before' => ['status' => AdjustmentStatus::Draft->value],
            ]);

            return $adjustment->load('lines');
        });
    }
}
