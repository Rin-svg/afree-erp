<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Ingestion\BillingFacts;
use Afree\Reporting\Application\Notifications\NotificationRuleEvaluator;

/**
 * Reçoit billing.invoice_overdue.v1 : marque la facture en retard
 * et déclenche les règles « facture en retard ».
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class HandleInvoiceOverdue implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.handle_invoice_overdue';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly BillingFacts $billingFacts,
        private readonly NotificationRuleEvaluator $rules,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->billingFacts->markInvoiceOverdue($event);
            $this->rules->onInvoiceOverdue($event);
        });
    }
}
