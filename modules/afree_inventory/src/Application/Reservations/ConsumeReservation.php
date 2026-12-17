<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Reservations;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\ReservationStatus;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\Infrastructure\Reservation;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Consomme une réservation confirmée quand la marchandise est livrée.
 *
 * La quantité livrée sort du stock réservé : la réservation passe à l'état
 * « Livré » quand tout est livré, ou garde le reste à livrer (« Réservé »)
 * pour une livraison partielle. Le mouvement de sortie, enregistré par
 * l'appelant, baisse le stock physique.
 */
final class ConsumeReservation
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly StockLedger $ledger,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * Consomme une quantité livrée sur la réservation confirmée d'une ligne de
     * commande et renvoie l'entrepôt de cette réservation (null s'il n'y en a
     * pas : la sortie se fera alors sur l'entrepôt par défaut).
     */
    public function forDeliveryLine(
        string $salesOrderId,
        string $salesOrderLineId,
        string $productId,
        Quantity $quantity,
    ): ?string {
        if (! $quantity->isPositive()) {
            return null;
        }

        return $this->database->transaction(
            function () use ($salesOrderId, $salesOrderLineId, $productId, $quantity): ?string {
                $query = Reservation::query()
                    ->where('sales_order_id', $salesOrderId)
                    ->where('product_id', $productId)
                    ->where('status', ReservationStatus::Confirmed->value);

                if ($salesOrderLineId !== '') {
                    $query->where('sales_order_line_id', $salesOrderLineId);
                } else {
                    $query->whereNull('sales_order_line_id');
                }

                /** @var Reservation|null $reservation */
                $reservation = $query->orderBy('id')->lockForUpdate()->first();

                if (! $reservation instanceof Reservation) {
                    return null;
                }

                $reserved = Quantity::fromDecimal((string) $reservation->quantity);
                $consumed = $reserved->greaterThanOrEqualTo($quantity) ? $quantity : $reserved;
                $remaining = $reserved->minus($consumed);

                $this->ledger->release($reservation->warehouse_id, $reservation->product_id, $consumed);

                if ($remaining->isPositive()) {
                    $reservation->forceFill(['quantity' => $remaining->toDecimal()])->save();
                } else {
                    $reservation->forceFill([
                        'status' => ReservationStatus::Delivered,
                        'delivered_at' => Carbon::now(),
                    ])->save();
                }

                $this->audit->record('inventory.reservation.consumed', 'inventory_reservations', $reservation->id, [
                    'after' => [
                        'consumed' => $consumed->toDecimal(),
                        'remaining' => $remaining->toDecimal(),
                    ],
                ]);

                return (string) $reservation->warehouse_id;
            },
        );
    }
}
