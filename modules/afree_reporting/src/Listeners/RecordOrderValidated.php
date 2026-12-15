<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Ingestion\SalesFacts;

/**
 * Reçoit sales.order_validated.v1 et remplit reporting_fact_sales.
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class RecordOrderValidated implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.record_order_validated';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly SalesFacts $salesFacts,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->salesFacts->recordOrderValidated($event);
        });
    }
}
