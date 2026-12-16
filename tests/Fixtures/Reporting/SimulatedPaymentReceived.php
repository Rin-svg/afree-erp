<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement billing.payment_received (module facturation, pas encore livré). */
final class SimulatedPaymentReceived extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'billing.payment_received';
    }
}
