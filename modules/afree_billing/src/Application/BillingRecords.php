<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Domain\BillingNotFound;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Billing\Infrastructure\BillingReceipt;
use Illuminate\Database\Eloquent\Collection;

final class BillingRecords
{
    public function order(string $orderId, bool $lock = false): BillingOrder
    {
        $query = BillingOrder::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        $order = $query->find($orderId);

        return $order ?? throw BillingNotFound::order($orderId);
    }

    public function line(BillingOrder $order, string $lineId, bool $lock = false): BillingOrderLine
    {
        $query = BillingOrderLine::query()
            ->where('order_id', $order->id)
            ->whereKey($lineId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $line = $query->first();

        return $line ?? throw BillingNotFound::line($lineId);
    }

    public function receipt(string $receiptId): BillingReceipt
    {
        $receipt = BillingReceipt::query()->find($receiptId);

        return $receipt ?? throw BillingNotFound::receipt($receiptId);
    }

    /** @return Collection<int, BillingOrderLine> */
    public function lines(BillingOrder $order): Collection
    {
        return BillingOrderLine::query()
            ->where('order_id', $order->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, BillingReceipt> */
    public function receipts(BillingOrder $order): Collection
    {
        return BillingReceipt::query()
            ->where('order_id', $order->id)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();
    }
}
