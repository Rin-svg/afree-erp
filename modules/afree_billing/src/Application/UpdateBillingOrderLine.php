<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Updates the product, quantity or unit price of a line of a draft order. */
final class UpdateBillingOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly OrderLineBuilder $lineBuilder,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $orderId, string $lineId, array $data): BillingOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $lineId, $data): BillingOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw BillingConflict::order($order->id, $order->status, 'update line');
            }

            $line = $this->records->line($order, $lineId, lock: true);
            $before = $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'line_total']);

            $this->lineBuilder->draftLine($order, $data, $line);
            $line->refresh();
            $this->totals->recalculate($order);

            $this->audit->record('billing.order.line_updated', 'afreebilling_order_line', $line->id, [
                'before' => $before,
                'after' => $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'line_total']),
            ]);

            return $line;
        });
    }
}
