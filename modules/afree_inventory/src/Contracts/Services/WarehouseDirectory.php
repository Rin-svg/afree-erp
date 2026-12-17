<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Services;

/**
 * Lecture des entrepôts par les autres modules.
 * Les résultats sont limités à l'organisation courante.
 *
 * Contrat possédé par afree_inventory : les autres modules l'importent, aucun ne le redéfinit.
 *
 * @since 0.1
 */
interface WarehouseDirectory
{
    /**
     * Identifiant de l'entrepôt par défaut de l'organisation courante.
     * Retourne null si aucun entrepôt actif n'est marqué par défaut.
     */
    public function defaultWarehouseId(): ?string;
}
