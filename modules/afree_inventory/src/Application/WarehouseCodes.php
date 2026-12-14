<?php

declare(strict_types=1);

namespace Afree\Inventory\Application;

use Afree\Inventory\Domain\WarehouseCodeTaken;
use Afree\Inventory\Infrastructure\Warehouse;

/**
 * Warehouse codes are stored in upper case and are unique among the
 * organization's active warehouses.
 */
final class WarehouseCodes
{
    public static function normalize(string $code): string
    {
        return strtoupper(trim($code));
    }

    public function assertAvailable(string $code, ?string $exceptWarehouseId = null): void
    {
        $taken = Warehouse::query()
            ->where('code', $code)
            ->when($exceptWarehouseId !== null, static fn ($query) => $query->whereKeyNot($exceptWarehouseId))
            ->exists();

        if ($taken) {
            throw WarehouseCodeTaken::forCode($code);
        }
    }
}
