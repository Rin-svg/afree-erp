<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reporting;

/** DONNÉES FICTIVES : simule l'événement billing.invoice_overdue (module facturation, pas encore livré). */
final class SimulatedInvoiceOverdue extends SimulatedSourceEvent
{
    public static function eventName(): string
    {
        return 'billing.invoice_overdue';
    }
}
