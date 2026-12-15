<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Adjustments;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\AdjustmentStatus;
use Afree\Inventory\Domain\Quantity;
use Afree\Inventory\Infrastructure\Models\Adjustment;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Records the quantities counted in a warehouse as a draft adjustment.
 * Nothing changes in stock until the adjustment is validated.
 */
final class CreateAdjustment
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  array{warehouse_id: string, reason?: string|null, lines: list<array{product_id: string, counted_quantity: string|int|float}>}  $data  validated input
     */
    public function __invoke(array $data, ?string $userId): Adjustment
    {
        // The warehouse must be an active warehouse of the current organization.
        if (! Warehouse::query()->whereKey($data['warehouse_id'])->exists()) {
            throw ValidationException::withMessages(['warehouse_id' => "Cet entrepôt n'existe pas."]);
        }

        return $this->database->transaction(function () use ($data, $userId): Adjustment {
            $adjustment = Adjustment::query()->create([
                'warehouse_id' => $data['warehouse_id'],
                'reason' => $data['reason'] ?? null,
                'status' => AdjustmentStatus::Draft,
                'created_by' => $userId,
            ]);

            foreach ($data['lines'] as $position => $line) {
                $adjustment->lines()->create([
                    'product_id' => $line['product_id'],
                    'position' => $position,
                    'counted_quantity' => Quantity::of((string) $line['counted_quantity'])->format(),
                ]);
            }

            $this->audit->record('inventory.adjustment.created', 'inventory_adjustments', $adjustment->id, [
                'after' => ['warehouse_id' => $adjustment->warehouse_id, 'lines' => count($data['lines'])],
            ]);

            return $adjustment->load('lines');
        });
    }
}
