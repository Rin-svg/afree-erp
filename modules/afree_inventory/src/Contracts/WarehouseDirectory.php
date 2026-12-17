<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts;

/**
 * Contrat public de afree_inventory : les autres modules (ventes, achats)
 * listent les entrepôts de l'organisation à travers cette interface.
 */
interface WarehouseDirectory
{
    /**
     * @return list<WarehouseSummary>
     */
    public function all(): array;
}
