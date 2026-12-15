<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement sales.order_validated (module ventes, pas encore livré). */
final class SimulatedOrderValidated extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'sales.order_validated';
    }
}
