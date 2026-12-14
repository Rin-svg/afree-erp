<?php

declare(strict_types=1);

namespace Afree\Inventory\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Infrastructure\Warehouse;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates a warehouse. The organization's first warehouse becomes the default
 * one; a new default warehouse replaces the previous one.
 */
final class CreateWarehouse
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly WarehouseCodes $codes,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Warehouse
    {
        return $this->database->transaction(function () use ($data): Warehouse {
            $code = WarehouseCodes::normalize((string) $data['code']);
            $this->codes->assertAvailable($code);

            $isFirst = ! Warehouse::query()->exists();
            $isDefault = $isFirst || (bool) ($data['is_default'] ?? false);

            if ($isDefault) {
                Warehouse::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $warehouse = Warehouse::query()->create([...$data, 'code' => $code, 'is_default' => $isDefault]);

            $this->audit->record('inventory.warehouse.created', 'inventory_warehouses', $warehouse->id, [
                'after' => $warehouse->only(['code', 'name', 'is_default']),
            ]);

            return $warehouse;
        });
    }
}
