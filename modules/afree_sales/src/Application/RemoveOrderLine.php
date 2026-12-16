<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Illuminate\Database\ConnectionInterface;

/** Removes a line from a draft order and recomputes its totals. */
final class RemoveOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, string $lineId): void
    {
        $this->database->transaction(function () use ($orderId, $lineId): void {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw SalesConflict::order($order->id, $order->status, 'remove line');
            }

            $line = $this->records->orderLine($order, $lineId, lock: true);
            $line->delete();
            $this->totals->recalculateOrder($order);

            $this->audit->record('sales.order.line_removed', 'afreesales_order_line', $lineId, [
                'before' => ['order_id' => $order->id, 'product_id' => $line->product_id, 'quantity' => $line->quantity],
            ]);
        });
    }
}
