<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Updates the product, quantity or unit price of a line of a draft order. */
final class UpdatePurchaseOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly OrderLineBuilder $lineBuilder,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $orderId, string $lineId, array $data): PurchaseOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $lineId, $data): PurchaseOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw PurchaseConflict::order($order->id, $order->status, 'update line');
            }

            $line = $this->records->line($order, $lineId, lock: true);
            $before = $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'line_total']);

            $this->lineBuilder->draftLine($order, $data, $line);
            $line->refresh();
            $this->totals->recalculate($order);

            $this->audit->record('purchase.order.line_updated', 'afreepurchase_order_line', $line->id, [
                'before' => $before,
                'after' => $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'line_total']),
            ]);

            return $line;
        });
    }
}
