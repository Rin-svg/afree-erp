<?php

declare(strict_types=1);

namespace Afree\Inventory\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the fields sent. Setting is_default to true moves the default flag
 * to this warehouse; the default flag cannot simply be removed, because the
 * organization must always keep one default warehouse.
 */
final class UpdateWarehouse
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly WarehouseCodes $codes,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $warehouseId, array $data): Warehouse
    {
        return $this->database->transaction(function () use ($warehouseId, $data): Warehouse {
            /** @var Warehouse $warehouse */
            $warehouse = Warehouse::query()->findOrFail($warehouseId);

            if (array_key_exists('code', $data)) {
                $data['code'] = WarehouseCodes::normalize((string) $data['code']);
                $this->codes->assertAvailable($data['code'], $warehouse->id);
            }

            // Only moving the default flag is allowed, never removing it.
            if (array_key_exists('is_default', $data) && $data['is_default'] !== true) {
                unset($data['is_default']);
            }

            if (($data['is_default'] ?? false) === true) {
                Warehouse::query()->whereKeyNot($warehouse->id)->where('is_default', true)->update(['is_default' => false]);
            }

            $before = $warehouse->only(array_keys($data));
            $warehouse->fill($data)->save();

            $this->audit->record('inventory.warehouse.updated', 'inventory_warehouses', $warehouse->id, [
                'before' => $before,
                'after' => $warehouse->only(array_keys($data)),
            ]);

            return $warehouse;
        });
    }
}
