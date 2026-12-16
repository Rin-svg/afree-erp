<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Adds a product line to a draft billing order and recomputes its total. */
final class AddBillingOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly OrderLineBuilder $lineBuilder,
        private readonly OrderTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $orderId, array $data): BillingOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $data): BillingOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw BillingConflict::order($order->id, $order->status, 'add line');
            }

            $line = $this->lineBuilder->draftLine($order, $data);
            $this->totals->recalculate($order);

            $this->audit->record('billing.order.line_added', 'afreebilling_order_line', $line->id, [
                'after' => [...$line->only(['order_id', 'product_id', 'sku', 'quantity', 'unit_price', 'line_total'])],
            ]);

            return $line;
        });
    }
}
