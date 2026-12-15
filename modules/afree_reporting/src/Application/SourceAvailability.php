<?php

declare(strict_types=1);

namespace Afree\Reporting\Application;

use Afree\Reporting\Domain\SourceModule;

/**
 * Dit si le module qui produit une donnée est actif.
 * Sans module producteur actif, le reporting affiche « Données indisponibles » au lieu d'une erreur.
 */
interface SourceAvailability
{
    public function isAvailable(SourceModule $source): bool;
}
