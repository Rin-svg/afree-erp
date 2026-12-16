<?php

declare(strict_types=1);

namespace Afree\Reporting\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Reporting\Application\Ingestion\StockFacts;

/**
 * Reçoit inventory.stock_movement_recorded.v1 et remplit reporting_fact_stock_movements.
 * Idempotent : un message livré deux fois n'est traité qu'une fois.
 */
final class RecordStockMovement implements EventListener
{
    public const string CONSUMER_NAME = 'reporting.record_stock_movement';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly StockFacts $stockFacts,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $this->stockFacts->recordMovement($event);
        });
    }
}
