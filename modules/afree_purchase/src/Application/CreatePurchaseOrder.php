<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Purchase\Contracts\Events\OrderCreated;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Creates a draft purchase order with its supplier (checked through the
 * partners' contract) and optional lines (products checked through the
 * catalog contract). The order number comes from the gapless document
 * numbering of the core. The row, the outbox event and the audit entry live
 * in one transaction.
 */
final class CreatePurchaseOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SupplierCheck $suppliers,
        private readonly PurchaseAmounts $amounts,
        private readonly OrderLineBuilder $lineBuilder,
        private readonly OrderTotals $totals,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): PurchaseOrder
    {
        return $this->database->transaction(function () use ($data): PurchaseOrder {
            $supplierId = is_string($data['supplier_id'] ?? null) ? $data['supplier_id'] : '';
            $supplier = $this->suppliers->assertActiveSupplier($supplierId);
            $currency = $this->amounts->currency($data['currency'] ?? null);
            $now = Carbon::now();
            $number = $this->numberer->next(new SequenceDefinition('purchase.order', 'BC', SequenceReset::Yearly), $now);

            $expectedDate = $data['expected_date'] ?? null;

            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()->create([
                'number' => $number,
                'supplier_id' => $supplier->id,
                'status' => PurchaseOrderStatus::Draft->value,
                'currency' => $currency,
                'total' => '0.00',
                'expected_date' => is_string($expectedDate) && $expectedDate !== '' ? $expectedDate : null,
                'notes' => $data['notes'] ?? null,
            ]);

            $lines = $data['lines'] ?? [];

            if (is_array($lines)) {
                foreach ($lines as $lineData) {
                    if (is_array($lineData)) {
                        $this->lineBuilder->draftLine($order, $lineData);
                    }
                }
            }

            $this->totals->recalculate($order);
            $order->refresh();

            $this->events->publish(new OrderCreated(
                $order->id,
                $order->number,
                $order->supplier_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('purchase.order.created', 'afreepurchase_order', $order->id, [
                'after' => $order->only(['number', 'supplier_id', 'status', 'currency', 'total']),
            ]);

            return $order;
        });
    }
}
