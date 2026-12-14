<?php

declare(strict_types=1);

namespace Afree\Inventory\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Database\ConnectionInterface;

/**
 * Archives a warehouse (soft delete): its history stays readable and its code
 * becomes free again. If it was the default warehouse, the oldest remaining
 * one becomes the default.
 */
final class ArchiveWarehouse
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $warehouseId): void
    {
        $this->database->transaction(function () use ($warehouseId): void {
            /** @var Warehouse $warehouse */
            $warehouse = Warehouse::query()->findOrFail($warehouseId);
            $wasDefault = $warehouse->is_default;
            $snapshot = $warehouse->only(['code', 'name', 'is_default']);

            $warehouse->is_default = false;
            $warehouse->save();
            $warehouse->delete();

            if ($wasDefault) {
                Warehouse::query()->oldest()->first()?->update(['is_default' => true]);
            }

            $this->audit->record('inventory.warehouse.archived', 'inventory_warehouses', $warehouseId, ['before' => $snapshot]);
        });
    }
}
