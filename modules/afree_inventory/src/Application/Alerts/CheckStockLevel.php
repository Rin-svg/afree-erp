<?php

declare(strict_types=1);

namespace Afree\Inventory\Application\Alerts;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Inventory\Contracts\Events\StockLevelLow;
use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Infrastructure\Models\StockThreshold;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Compares the available quantity with the minimum of a product in a
 * warehouse. To be called after every change of stock (movement, reservation).
 *
 * - available < minimum and the alert was not sent yet → StockLevelLow is
 *   published once, and the threshold remembers it is below;
 * - available >= minimum again → the threshold is re-armed, so the next
 *   crossing sends a new alert;
 * - otherwise nothing happens: no alert at every movement.
 */
final class CheckStockLevel
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AvailableStock $stock,
        private readonly EventPublisher $events,
    ) {}

    /** @return bool true when an alert was published */
    public function __invoke(string $warehouseId, string $productId): bool
    {
        return $this->database->transaction(function () use ($warehouseId, $productId): bool {
            // The lock stops two movements at the same time from sending the alert twice.
            $threshold = StockThreshold::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if ($threshold === null) {
                return false;
            }

            $available = Quantity::fromDecimal($this->stock->available($warehouseId, $productId));
            $minimum = Quantity::fromDecimal((string) $threshold->minimum_quantity);
            $below = ! $available->greaterThanOrEqualTo($minimum);

            $threshold->last_available_quantity = $available->toDecimal();
            $alert = $below && ! $threshold->is_below;

            if ($alert) {
                $threshold->last_alerted_at = Carbon::now();
                $this->events->publish(new StockLevelLow(
                    productId: $productId,
                    warehouseId: $warehouseId,
                    quantityAvailable: $available->toDecimal(),
                    minimumQuantity: $minimum->toDecimal(),
                ));
            }

            $threshold->is_below = $below;
            $threshold->save();

            return $alert;
        });
    }
}
