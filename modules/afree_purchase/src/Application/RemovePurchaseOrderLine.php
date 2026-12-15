<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Purchase\Domain\PurchaseConflict;
use Illuminate\Database\ConnectionInterface;

/** Removes a line from a draft purchase order and recomputes its total. */
final class RemovePurchaseOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, string $lineId): void
    {
        $this->database->transaction(function () use ($orderId, $lineId): void {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw PurchaseConflict::order($order->id, $order->status, 'remove line');
            }

            $line = $this->records->line($order, $lineId, lock: true);
            $before = $line->only(['order_id', 'product_id', 'sku', 'quantity', 'unit_price', 'line_total']);
            $line->delete();
            $this->totals->recalculate($order);

            $this->audit->record('purchase.order.line_removed', 'afreepurchase_order_line', $lineId, [
                'before' => $before,
            ]);
        });
    }
}
