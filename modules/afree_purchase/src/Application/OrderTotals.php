<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;

/** Recomputes the order total from its lines, without any float. */
final class OrderTotals
{
    public function recalculate(PurchaseOrder $order): void
    {
        $total = Money::zero($order->currency);

        /** @var PurchaseOrderLine $line */
        foreach (PurchaseOrderLine::query()->where('order_id', $order->id)->get() as $line) {
            $total = $total->plus($line->lineTotalMoney($order->currency));
        }

        $order->total = $total->amount();
        $order->save();
    }
}
