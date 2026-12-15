<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

/**
 * Événements consommés par le reporting (fiche du module 10).
 * Le format attendu de chaque événement est décrit dans docs/events.md :
 * c'est le contrat que les modules producteurs doivent respecter.
 */
final class SourceEvents
{
    public const string ORDER_VALIDATED = 'sales.order_validated';

    public const string INVOICE_GENERATED = 'billing.invoice_generated';

    public const string PAYMENT_RECEIVED = 'billing.payment_received';

    public const string INVOICE_OVERDUE = 'billing.invoice_overdue';

    public const string STOCK_MOVEMENT_RECORDED = 'inventory.stock_movement_recorded';

    public const string STOCK_LEVEL_LOW = 'inventory.stock_level_low';

    public const string EMPLOYEE_CREATED = 'hr.employee_created';

    public const int VERSION = 1;
}
