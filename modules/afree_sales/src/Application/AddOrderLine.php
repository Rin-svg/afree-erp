<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Adds a product line to a draft order and recomputes its totals. */
final class AddOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $orderId, array $data): SalesOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $data): SalesOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw SalesConflict::order($order->id, $order->status, 'add line');
            }

            $priced = $this->lineBuilder->price($order->customer_id, $order->currency, $data);

            /** @var SalesOrderLine $line */
            $line = SalesOrderLine::query()->create([
                'order_id' => $order->id,
                'warehouse_id' => $this->warehouse($data['warehouse_id'] ?? null),
                'delivered_quantity' => '0.000',
                'reservation_status' => SalesOrderLine::RESERVATION_NONE,
                ...$priced->lineValues(),
            ]);
            $this->totals->recalculateOrder($order);

            $this->audit->record('sales.order.line_added', 'afreesales_order_line', $line->id, [
                'after' => $line->only(['order_id', 'product_id', 'sku', 'quantity', 'unit_price', 'total_incl_tax']),
            ]);

            return $line;
        });
    }

    private function warehouse(mixed $warehouseId): ?string
    {
        return is_string($warehouseId) && trim($warehouseId) !== '' ? trim($warehouseId) : null;
    }
}
