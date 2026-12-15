<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Ingestion\BillingFacts;

/**
 * Reçoit billing.invoice_generated.v1 et remplit reporting_fact_invoices.
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class RecordInvoiceGenerated implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.record_invoice_generated';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly BillingFacts $billingFacts,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->billingFacts->recordInvoiceGenerated($event);
        });
    }
}
