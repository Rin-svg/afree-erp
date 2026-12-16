<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Sales\Contracts\Events\OrderValidated;
use Afree\Sales\Contracts\Events\StockReservationRequested;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Validates a draft order. It publishes sales.order_validated.v1 for the
 * reporting, then asks afree_inventory to reserve the stock of the storable
 * lines with sales.stock_reservation_requested.v1 (ADR 0005: no shared
 * transaction between modules). Each storable line must name its warehouse.
 */
final class ValidateOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId): SalesOrder
    {
        return $this->database->transaction(function () use ($orderId): SalesOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canValidate()) {
                throw SalesConflict::order($order->id, $order->status, 'validate');
            }

            /** @var list<SalesOrderLine> $lines */
            $lines = SalesOrderLine::query()
                ->where('order_id', $order->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->all();

            if ($lines === []) {
                throw SalesInvalid::noLines();
            }

            $reservationLines = [];

            foreach ($lines as $line) {
                if (! $line->is_storable) {
                    continue;
                }

                $warehouseId = $line->warehouse_id !== null ? trim($line->warehouse_id) : '';

                if ($warehouseId === '') {
                    throw SalesInvalid::missingWarehouse($line->name);
                }

                $line->reservation_status = SalesOrderLine::RESERVATION_PENDING;
                $line->save();

                $reservationLines[] = [
                    'sales_order_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'warehouse_id' => $warehouseId,
                    'quantity' => (string) $line->quantity,
                ];
            }

            $before = $order->status;
            $order->status = SalesOrderStatus::Validated->value;
            $order->stock_status = $reservationLines === [] ? SalesOrder::STOCK_NOT_REQUIRED : SalesOrder::STOCK_PENDING;
            $order->validated_at = Carbon::now();
            $order->save();

            $reportingLines = array_map(static fn (SalesOrderLine $line): array => [
                'product_id' => $line->product_id,
                'product_name' => $line->name,
                'quantity' => (string) $line->quantity,
                'total_excl_tax' => bcadd((string) $line->total_excl_tax, '0', 2),
            ], $lines);

            $this->events->publish(new OrderValidated(
                orderId: $order->id,
                orderNumber: $order->number,
                customerId: $order->customer_id,
                customerName: $order->customer_name,
                currency: $order->currency,
                validatedAt: $order->validated_at->toDateString(),
                lines: $reportingLines,
            ));

            if ($reservationLines !== []) {
                $this->events->publish(new StockReservationRequested($order->id, $reservationLines));
            }

            $this->audit->record('sales.order.validated', 'afreesales_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'stock_status' => $order->stock_status],
            ]);

            return $order;
        });
    }
}
