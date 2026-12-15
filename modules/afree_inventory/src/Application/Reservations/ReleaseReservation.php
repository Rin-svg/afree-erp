<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Reservations;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Inventory\Contracts\Events\StockReleased;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\ReservationStatus;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\Reservation;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Libère une réservation confirmée et rend la quantité au stock. */
final class ReleaseReservation
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly StockLedger $ledger,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $reservationId): Reservation
    {
        return $this->database->transaction(function () use ($reservationId): Reservation {
            /** @var Reservation $reservation */
            $reservation = Reservation::query()->lockForUpdate()->findOrFail($reservationId);

            return $this->releaseOne($reservation);
        });
    }

    /** Libère toutes les réservations confirmées d'une commande annulée. */
    public function forSalesOrder(string $salesOrderId): int
    {
        return $this->database->transaction(function () use ($salesOrderId): int {
            $ids = Reservation::query()
                ->where('sales_order_id', $salesOrderId)
                ->where('status', ReservationStatus::Confirmed->value)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $released = 0;

            foreach ($ids as $id) {
                /** @var Reservation|null $reservation */
                $reservation = Reservation::query()->lockForUpdate()->find($id);

                if (! $reservation instanceof Reservation) {
                    continue;
                }

                $this->releaseOne($reservation);
                $released++;
            }

            return $released;
        });
    }

    private function releaseOne(Reservation $reservation): Reservation
    {
        if ($reservation->status !== ReservationStatus::Confirmed) {
            return $reservation;
        }

        $quantity = Quantity::fromDecimal((string) $reservation->quantity);

        $this->ledger->release($reservation->warehouse_id, $reservation->product_id, $quantity);

        $reservation->forceFill([
            'status' => ReservationStatus::Released,
            'released_at' => Carbon::now(),
        ])->save();

        $this->events->publish(new StockReleased(
            reservationId: $reservation->id,
            salesOrderId: $reservation->sales_order_id,
            salesOrderLineId: $reservation->sales_order_line_id,
            productId: $reservation->product_id,
            warehouseId: $reservation->warehouse_id,
            quantity: $quantity->toDecimal(),
        ));

        $this->audit->record('inventory.reservation.released', 'inventory_reservations', $reservation->id, [
            'after' => ['quantity' => $quantity->toDecimal()],
        ]);

        return $reservation;
    }
}
