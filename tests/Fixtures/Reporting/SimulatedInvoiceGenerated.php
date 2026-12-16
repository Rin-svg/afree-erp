<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement billing.invoice_generated (module facturation, pas encore livré). */
final class SimulatedInvoiceGenerated extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'billing.invoice_generated';
    }
}
