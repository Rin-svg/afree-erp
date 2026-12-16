<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Sales\Infrastructure\Quote;
use Afree\Sales\Infrastructure\QuoteLine;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;

/** Recomputes totals of a quote or an order from its lines, without any float. */
final class SalesTotals
{
    public function recalculateQuote(Quote $quote): void
    {
        $subtotal = Money::zero($quote->currency);
        $tax = Money::zero($quote->currency);
        $total = Money::zero($quote->currency);

        /** @var QuoteLine $line */
        foreach (QuoteLine::query()->where('quote_id', $quote->id)->get() as $line) {
            $subtotal = $subtotal->plus($line->totalExclTaxMoney($quote->currency));
            $tax = $tax->plus($line->totalTaxMoney($quote->currency));
            $total = $total->plus($line->totalInclTaxMoney($quote->currency));
        }

        $quote->subtotal = $subtotal->amount();
        $quote->tax_total = $tax->amount();
        $quote->total = $total->amount();
        $quote->save();
    }

    public function recalculateOrder(SalesOrder $order): void
    {
        $subtotal = Money::zero($order->currency);
        $tax = Money::zero($order->currency);
        $total = Money::zero($order->currency);

        /** @var SalesOrderLine $line */
        foreach (SalesOrderLine::query()->where('order_id', $order->id)->get() as $line) {
            $subtotal = $subtotal->plus($line->totalExclTaxMoney($order->currency));
            $tax = $tax->plus($line->totalTaxMoney($order->currency));
            $total = $total->plus($line->totalInclTaxMoney($order->currency));
        }

        $order->subtotal = $subtotal->amount();
        $order->tax_total = $tax->amount();
        $order->total = $total->amount();
        $order->save();
    }
}
