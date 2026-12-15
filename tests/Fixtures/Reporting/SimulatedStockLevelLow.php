<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement inventory.stock_level_low (module stocks, pas encore livré). */
final class SimulatedStockLevelLow extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'inventory.stock_level_low';
    }
}
