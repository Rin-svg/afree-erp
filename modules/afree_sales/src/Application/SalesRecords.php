<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Sales\Domain\SalesNotFound;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\DeliveryLine;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\Eloquent\Collection;

/** Finds the records of afree_sales inside the current organization. */
final class SalesRecords
{
    public function quote(string $quoteId, bool $lock = false): Quote
    {
        $query = Quote::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        $quote = $query->find($quoteId);

        return $quote ?? throw SalesNotFound::quote($quoteId);
    }

    public function quoteLine(Quote $quote, string $lineId, bool $lock = false): QuoteLine
    {
        $query = QuoteLine::query()
            ->where('quote_id', $quote->id)
            ->whereKey($lineId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $line = $query->first();

        return $line ?? throw SalesNotFound::line($lineId);
    }

    public function order(string $orderId, bool $lock = false): SalesOrder
    {
        $query = SalesOrder::query();

        if ($lock) {
            $query->lockForUpdate();
        }

        $order = $query->find($orderId);

        return $order ?? throw SalesNotFound::order($orderId);
    }

    public function orderLine(SalesOrder $order, string $lineId, bool $lock = false): SalesOrderLine
    {
        $query = SalesOrderLine::query()
            ->where('order_id', $order->id)
            ->whereKey($lineId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $line = $query->first();

        return $line ?? throw SalesNotFound::line($lineId);
    }

    public function delivery(string $deliveryId): Delivery
    {
        $delivery = Delivery::query()->find($deliveryId);

        return $delivery ?? throw SalesNotFound::delivery($deliveryId);
    }

    /** @return Collection<int, QuoteLine> */
    public function quoteLines(Quote $quote): Collection
    {
        return QuoteLine::query()
            ->where('quote_id', $quote->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, SalesOrderLine> */
    public function orderLines(SalesOrder $order): Collection
    {
        return SalesOrderLine::query()
            ->where('order_id', $order->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, Delivery> */
    public function deliveries(SalesOrder $order): Collection
    {
        return Delivery::query()
            ->where('order_id', $order->id)
            ->orderBy('delivered_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, DeliveryLine> */
    public function deliveryLines(Delivery $delivery): Collection
    {
        return DeliveryLine::query()
            ->where('delivery_id', $delivery->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
