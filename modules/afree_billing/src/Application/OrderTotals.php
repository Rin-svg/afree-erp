<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;

final class OrderTotals
{
    public function recalculate(BillingOrder $order): void
    {
        $total = Money::zero($order->currency);

        foreach (BillingOrderLine::query()->where('order_id', $order->id)->get() as $line) {
            $total = $total->plus($line->lineTotalMoney($order->currency));
        }

        $order->total = $total->amount();
        $order->save();
    }
}
