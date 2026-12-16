<?php

declare(strict_types=1);

namespace Afree\Purchase\Infrastructure;

use Afree\Purchase\Contracts\Dto\PurchaseOrderLineSummary;
use Afree\Purchase\Contracts\Dto\PurchaseOrderSummary;
use Afree\Purchase\Contracts\Services\PurchaseOrderQuery;
use Afree\Purchase\Domain\PurchaseOrderStatus;

final class EloquentPurchaseOrderQuery implements PurchaseOrderQuery
{
    public function findById(string $id): ?PurchaseOrderSummary
    {
        $order = PurchaseOrder::query()->with('lines')->find($id);

        return $order !== null ? $this->toSummary($order) : null;
    }

    public function exists(string $id): bool
    {
        return PurchaseOrder::query()->whereKey($id)->exists();
    }

    /**
     * @return list<PurchaseOrderSummary>
     */
    public function findOpenBySupplier(string $supplierId): array
    {
        $openStatuses = array_map(
            static fn (PurchaseOrderStatus $s): string => $s->value,
            array_filter(PurchaseOrderStatus::cases(), static fn (PurchaseOrderStatus $s): bool => $s->isOpen())
        );

        return PurchaseOrder::query()
            ->with('lines')
            ->where('supplier_id', $supplierId)
            ->whereIn('status', $openStatuses)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PurchaseOrder $order): PurchaseOrderSummary => $this->toSummary($order))
            ->values()
            ->all();
    }

    private function toSummary(PurchaseOrder $order): PurchaseOrderSummary
    {
        $status = $order->status instanceof PurchaseOrderStatus
            ? $order->status->value
            : (string) $order->status;

        $lines = $order->lines->map(
            static fn (PurchaseOrderLine $line): PurchaseOrderLineSummary => new PurchaseOrderLineSummary(
                id: (string) $line->id,
                productId: $line->product_id !== null ? (string) $line->product_id : null,
                description: (string) $line->description,
                quantityOrdered: (string) $line->quantity_ordered,
                quantityReceived: (string) $line->quantity_received,
                unitPrice: (string) $line->unit_price,
                lineTotal: (string) $line->line_total,
            )
        )->values()->all();

        return new PurchaseOrderSummary(
            id: (string) $order->id,
            reference: (string) $order->reference,
            supplierId: (string) $order->supplier_id,
            supplierNameSnapshot: (string) $order->supplier_name,
            status: $status,
            totalAmount: (string) $order->total_amount,
            currency: (string) $order->currency,
            expectedDeliveryDate: $order->expected_delivery_on?->format('Y-m-d'),
            lines: $lines,
        );
    }
}
