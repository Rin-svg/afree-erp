<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Purchase\Domain\PurchaseNotFound;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Afree\Purchase\Infrastructure\PurchaseReceipt;
use Illuminate\Database\Eloquent\Collection;

/**
 * Loads the module's records in the current organization (the models carry
 * the organization scope) and turns a miss into a business exception.
 */
final class PurchaseRecords
{
    public function order(string $orderId, bool $lock = false): PurchaseOrder
    {
        $query = PurchaseOrder::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        /** @var PurchaseOrder|null $order */
        $order = $query->find($orderId);

        return $order ?? throw PurchaseNotFound::order($orderId);
    }

    public function line(PurchaseOrder $order, string $lineId, bool $lock = false): PurchaseOrderLine
    {
        $query = PurchaseOrderLine::query()
            ->where('order_id', $order->id)
            ->whereKey($lineId);

        if ($lock) {
            $query->lockForUpdate();
        }

        /** @var PurchaseOrderLine|null $line */
        $line = $query->first();

        return $line ?? throw PurchaseNotFound::line($lineId);
    }

    public function receipt(string $receiptId): PurchaseReceipt
    {
        /** @var PurchaseReceipt|null $receipt */
        $receipt = PurchaseReceipt::query()->find($receiptId);

        return $receipt ?? throw PurchaseNotFound::receipt($receiptId);
    }

    /** @return Collection<int, PurchaseOrderLine> */
    public function lines(PurchaseOrder $order): Collection
    {
        return PurchaseOrderLine::query()
            ->where('order_id', $order->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, PurchaseReceipt> */
    public function receipts(PurchaseOrder $order): Collection
    {
        return PurchaseReceipt::query()
            ->where('order_id', $order->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
    }
}
