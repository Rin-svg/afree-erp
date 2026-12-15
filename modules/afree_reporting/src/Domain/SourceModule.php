<?php

declare(strict_types=1);

namespace Afree\Reporting\Domain;

/**
 * Modules qui alimentent le reporting par leurs événements.
 * Si le module n'est pas actif, ses indicateurs et rapports affichent « Données indisponibles ».
 */
enum SourceModule: string
{
    case Sales = 'afree_sales';
    case Billing = 'afree_billing';
    case Inventory = 'afree_inventory';
    case Hr = 'afree_hr';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Ventes',
            self::Billing => 'Facturation',
            self::Inventory => 'Stocks',
            self::Hr => 'Ressources humaines',
        };
    }
}
