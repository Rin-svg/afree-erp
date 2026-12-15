<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement inventory.stock_movement_recorded (module stocks, pas encore livré). */
final class SimulatedStockMovementRecorded extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'inventory.stock_movement_recorded';
    }
}
