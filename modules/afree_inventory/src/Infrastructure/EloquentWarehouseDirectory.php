<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Inventory\Contracts\WarehouseDirectory;
use Afree\Inventory\Contracts\WarehouseSummary;

/** Implémentation du contrat public, lue dans les entrepôts de l'organisation courante. */
final class EloquentWarehouseDirectory implements WarehouseDirectory
{
    public function all(): array
    {
        return Warehouse::query()
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get()
            ->map(static fn (Warehouse $warehouse): WarehouseSummary => new WarehouseSummary(
                $warehouse->id,
                $warehouse->code,
                $warehouse->name,
                $warehouse->is_default,
            ))
            ->all();
    }
}
