<?php

declare(strict_types=1);

namespace Afree\Inventory\Listeners;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Inventory\Application\Reservations\ReleaseReservation;
use UnexpectedValueException;

/**
 * Écoute l'annulation d'une commande (sales.order_cancelled.v1) et libère
 * toutes ses réservations confirmées.
 */
final class ReleaseStockForSalesOrder implements EventListener
{
    public const string CONSUMER_NAME = 'inventory.release_stock_for_sales_order';

    public function __construct(
        private readonly Idempotency $idempotency,
        private readonly ReleaseReservation $releaseReservation,
    ) {}

    public function handle(EventEnvelope $event): void
    {
        $this->idempotency->once(self::CONSUMER_NAME, $event->messageId, function () use ($event): void {
            $salesOrderId = $event->payload['sales_order_id'] ?? null;

            if (! is_string($salesOrderId) || $salesOrderId === '') {
                throw new UnexpectedValueException("Champ [sales_order_id] absent de l'événement d'annulation.");
            }

            $this->releaseReservation->forSalesOrder($salesOrderId);
        });
    }
}
