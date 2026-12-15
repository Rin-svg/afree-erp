<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Adds a product line to a draft purchase order and recomputes its total. */
final class AddPurchaseOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly OrderLineBuilder $lineBuilder,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $orderId, array $data): PurchaseOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $data): PurchaseOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw PurchaseConflict::order($order->id, $order->status, 'add line');
            }

            $line = $this->lineBuilder->draftLine($order, $data);
            $this->totals->recalculate($order);

            $this->audit->record('purchase.order.line_added', 'afreepurchase_order_line', $line->id, [
                'after' => [...$line->only(['order_id', 'product_id', 'sku', 'quantity', 'unit_price', 'line_total'])],
            ]);

            return $line;
        });
    }
}
