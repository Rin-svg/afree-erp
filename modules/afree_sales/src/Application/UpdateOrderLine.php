<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;

/** Updates a line of a draft order (product, quantity, unit price or warehouse). */
final class UpdateOrderLine
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $orderId, string $lineId, array $data): SalesOrderLine
    {
        return $this->database->transaction(function () use ($orderId, $lineId, $data): SalesOrderLine {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw SalesConflict::order($order->id, $order->status, 'update line');
            }

            $line = $this->records->orderLine($order, $lineId, lock: true);
            $previous = new PricedLine(
                productId: $line->product_id,
                sku: $line->sku,
                name: $line->name,
                unitId: $line->unit_id,
                isStorable: (bool) $line->is_storable,
                quantity: (string) $line->quantity,
                unitPrice: bcadd((string) $line->unit_price, '0', 2),
                taxRate: (string) $line->tax_rate,
                totalExclTax: bcadd((string) $line->total_excl_tax, '0', 2),
                totalTax: bcadd((string) $line->total_tax, '0', 2),
                totalInclTax: bcadd((string) $line->total_incl_tax, '0', 2),
            );

            $priced = $this->lineBuilder->price($order->customer_id, $order->currency, $data, $previous);
            $line->fill($priced->lineValues());

            if (array_key_exists('warehouse_id', $data)) {
                $line->warehouse_id = is_string($data['warehouse_id']) && trim($data['warehouse_id']) !== ''
                    ? trim($data['warehouse_id'])
                    : null;
            }

            $line->save();
            $this->totals->recalculateOrder($order);

            $this->audit->record('sales.order.line_updated', 'afreesales_order_line', $line->id, [
                'after' => $line->only(['product_id', 'sku', 'quantity', 'unit_price', 'warehouse_id', 'total_incl_tax']),
            ]);

            return $line;
        });
    }
}
