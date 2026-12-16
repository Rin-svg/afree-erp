<?php

declare(strict_types=1);

namespace Afree\Sales\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Sales\Application\UpdateStockReservation;

/**
 * Listens to inventory.stock_reserved.v1 and
 * inventory.stock_reservation_refused.v1 and keeps the reservation status of
 * the order lines up to date. Idempotent: a redelivered message is applied
 * only once.
 */
final class TrackStockReservation implements EventListener
{
    public const string CONSUMER_NAME = 'sales.track_stock_reservation';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly UpdateStockReservation $updateStockReservation,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            ($this->updateStockReservation)($event);
        });
    }
}
