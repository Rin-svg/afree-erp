<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use UnexpectedValueException;

/**
 * Applies the stock reservation answer of afree_inventory
 * (inventory.stock_reserved.v1 or inventory.stock_reservation_refused.v1) to
 * the matching order line, then recomputes the stock status of the order.
 */
final class UpdateStockReservation
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(EventEnvelope $event): void
    {
        $orderId = $event->payload['sales_order_id'] ?? null;

        if (! is_string($orderId) || $orderId === '') {
            throw new UnexpectedValueException("Champ [sales_order_id] absent de l'événement de réservation.");
        }

        $lineId = $event->payload['sales_order_line_id'] ?? null;
        $reserved = $event->name === 'inventory.stock_reserved';

        $this->database->transaction(function () use ($orderId, $lineId, $reserved): void {
            $order = SalesOrder::query()->whereKey($orderId)->lockForUpdate()->first();

            if ($order === null) {
                return;
            }

            if (is_string($lineId) && $lineId !== '') {
                $line = SalesOrderLine::query()
                    ->where('order_id', $order->id)
                    ->whereKey($lineId)
                    ->lockForUpdate()
                    ->first();

                if ($line !== null) {
                    $line->reservation_status = $reserved
                        ? SalesOrderLine::RESERVATION_RESERVED
                        : SalesOrderLine::RESERVATION_REFUSED;
                    $line->save();
                }
            }

            $before = $order->stock_status;
            $order->stock_status = $this->stockStatus($order);
            $order->save();

            if ($before !== $order->stock_status) {
                $this->audit->record('sales.order.stock_status_changed', 'afreesales_order', $order->id, [
                    'before' => ['stock_status' => $before],
                    'after' => ['stock_status' => $order->stock_status],
                ]);
            }
        });
    }

    private function stockStatus(SalesOrder $order): string
    {
        $lines = SalesOrderLine::query()
            ->where('order_id', $order->id)
            ->where('is_storable', true)
            ->get();

        if ($lines->isEmpty()) {
            return SalesOrder::STOCK_NOT_REQUIRED;
        }

        $statuses = $lines->map(static fn (SalesOrderLine $line): string => $line->reservation_status)->all();

        if (in_array(SalesOrderLine::RESERVATION_REFUSED, $statuses, true)) {
            return SalesOrder::STOCK_REFUSED;
        }

        if ($statuses !== [] && array_unique($statuses) === [SalesOrderLine::RESERVATION_RESERVED]) {
            return SalesOrder::STOCK_RESERVED;
        }

        return SalesOrder::STOCK_PENDING;
    }
}
