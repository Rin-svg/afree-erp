<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Ingestion\BillingFacts;

/**
 * Reçoit billing.payment_received.v1 et remplit reporting_fact_payments.
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class RecordPaymentReceived implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.record_payment_received';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly BillingFacts $billingFacts,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->billingFacts->recordPaymentReceived($event);
        });
    }
}
