<?php

declare(strict_types=1);

namespace Afree\Inventory\Infrastructure;

use Afree\Inventory\Contracts\Services\WarehouseDirectory;

/**
 * Implémentation Eloquent de WarehouseDirectory.
 *
 * Lit les entrepôts non archivés de l'organisation courante (scope de
 * BelongsToOrganization) et renvoie celui qui porte le rôle par défaut.
 */
final class EloquentWarehouseDirectory implements WarehouseDirectory
{
    public function defaultWarehouseId(): ?string
    {
        $id = Warehouse::query()->where('is_default', true)->value('id');

        return is_string($id) ? $id : null;
    }
}
