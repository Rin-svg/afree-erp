<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Billing\Domain\BillingConflict;
use Illuminate\Database\ConnectionInterface;

/** Removes a line from a draft billing order and recomputes its total. */
final class RemoveBillingOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, string $lineId): void
    {
        $this->database->transaction(function () use ($orderId, $lineId): void {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw BillingConflict::order($order->id, $order->status, 'remove line');
            }

            $line = $this->records->line($order, $lineId, lock: true);
            $before = $line->only(['order_id', 'product_id', 'sku', 'quantity', 'unit_price', 'line_total']);
            $line->delete();
            $this->totals->recalculate($order);

            $this->audit->record('billing.order.line_removed', 'afreebilling_order_line', $lineId, [
                'before' => $before,
            ]);
        });
    }
}
