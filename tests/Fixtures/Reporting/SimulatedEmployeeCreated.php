<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement hr.employee_created (module RH, pas encore livré). */
final class SimulatedEmployeeCreated extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'hr.employee_created';
    }
}
