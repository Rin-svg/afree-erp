<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Reservations;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Inventory\Contracts\Events\StockReservationRefused;
use Afree\Inventory\Contracts\Events\StockReserved;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\ReservationStatus;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\Reservation;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Réserve une quantité pour une ligne de commande, dans SA transaction.
 *
 * ADR 0005 : sales publie une demande, ce module réserve et publie ensuite
 * une confirmation ou un refus. Aucune transaction partagée entre modules.
 */
final class RequestReservation
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly StockLedger $ledger,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(
        string $salesOrderId,
        ?string $salesOrderLineId,
        string $productId,
        string $warehouseId,
        Quantity $quantity,
    ): Reservation {
        if (! $quantity->isPositive()) {
            throw new InvalidArgumentException('La quantité à réserver doit être strictement positive.');
        }

        return $this->database->transaction(
            function () use ($salesOrderId, $salesOrderLineId, $productId, $warehouseId, $quantity): Reservation {
                $existing = $this->findExisting($salesOrderId, $salesOrderLineId, $productId, $warehouseId);

                if ($existing instanceof Reservation) {
                    return $existing;
                }

                // Le verrou sur la ligne de stock sérialise les demandes du
                // même produit et du même entrepôt.
                $available = $this->ledger->lockAvailable($warehouseId, $productId);

                if ($available->greaterThanOrEqualTo($quantity)) {
                    return $this->confirm($salesOrderId, $salesOrderLineId, $productId, $warehouseId, $quantity);
                }

                return $this->refuse(
                    $salesOrderId,
                    $salesOrderLineId,
                    $productId,
                    $warehouseId,
                    $quantity,
                    'Quantité disponible insuffisante ('.$available->toDecimal().').',
                );
            },
        );
    }

    private function confirm(
        string $salesOrderId,
        ?string $salesOrderLineId,
        string $productId,
        string $warehouseId,
        Quantity $quantity,
    ): Reservation {
        $reservation = Reservation::query()->create([
            'sales_order_id' => $salesOrderId,
            'sales_order_line_id' => $salesOrderLineId,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity' => $quantity->toDecimal(),
            'status' => ReservationStatus::Confirmed,
            'confirmed_at' => Carbon::now(),
        ]);

        $this->ledger->hold($warehouseId, $productId, $quantity);

        $this->events->publish(new StockReserved(
            reservationId: $reservation->id,
            salesOrderId: $salesOrderId,
            salesOrderLineId: $salesOrderLineId,
            productId: $productId,
            warehouseId: $warehouseId,
            quantity: $quantity->toDecimal(),
        ));

        $this->audit->record('inventory.reservation.confirmed', 'inventory_reservations', $reservation->id, [
            'after' => [
                'quantity' => $quantity->toDecimal(),
                'sales_order_id' => $salesOrderId,
            ],
        ]);

        return $reservation;
    }

    private function refuse(
        string $salesOrderId,
        ?string $salesOrderLineId,
        string $productId,
        string $warehouseId,
        Quantity $quantity,
        string $reason,
    ): Reservation {
        $reservation = Reservation::query()->create([
            'sales_order_id' => $salesOrderId,
            'sales_order_line_id' => $salesOrderLineId,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity' => $quantity->toDecimal(),
            'status' => ReservationStatus::Refused,
            'refusal_reason' => $reason,
        ]);

        $this->events->publish(new StockReservationRefused(
            reservationId: $reservation->id,
            salesOrderId: $salesOrderId,
            salesOrderLineId: $salesOrderLineId,
            productId: $productId,
            warehouseId: $warehouseId,
            quantity: $quantity->toDecimal(),
            reason: $reason,
        ));

        $this->audit->record('inventory.reservation.refused', 'inventory_reservations', $reservation->id, [
            'after' => ['reason' => $reason],
        ]);

        return $reservation;
    }

    private function findExisting(
        string $salesOrderId,
        ?string $salesOrderLineId,
        string $productId,
        string $warehouseId,
    ): ?Reservation {
        $query = Reservation::query()
            ->where('sales_order_id', $salesOrderId)
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId);

        if ($salesOrderLineId === null) {
            $query->whereNull('sales_order_line_id');
        } else {
            $query->where('sales_order_line_id', $salesOrderLineId);
        }

        return $query->first();
    }
}
