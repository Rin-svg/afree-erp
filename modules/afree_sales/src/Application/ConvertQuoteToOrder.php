<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Sales\Contracts\Events\OrderCreated;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Infrastructure\QuoteLine;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Converts an accepted quote into a draft sales order. The lines are copied
 * with their snapshot and amounts; the quote keeps the id of its order.
 */
final class ConvertQuoteToOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly SalesTotals $totals,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (expected_delivery_date, notes, warehouse_id) */
    public function __invoke(string $quoteId, array $data = []): SalesOrder
    {
        return $this->database->transaction(function () use ($quoteId, $data): SalesOrder {
            $quote = $this->records->quote($quoteId, lock: true);

            if (! $quote->statusEnum()->canConvert()) {
                throw SalesConflict::quote($quote->id, $quote->status, 'convert');
            }

            if ($quote->converted_order_id !== null) {
                throw SalesConflict::alreadyConverted($quote->id);
            }

            /** @var list<QuoteLine> $quoteLines */
            $quoteLines = $this->records->quoteLines($quote)->all();

            if ($quoteLines === []) {
                throw SalesInvalid::noLines();
            }

            $expected = $data['expected_delivery_date'] ?? null;
            $warehouse = $data['warehouse_id'] ?? null;

            /** @var SalesOrder $order */
            $order = SalesOrder::query()->create([
                'number' => $this->numberer->next(new SequenceDefinition('sales.order', 'CMD', SequenceReset::Yearly), Carbon::now()),
                'customer_id' => $quote->customer_id,
                'customer_name' => $quote->customer_name,
                'quote_id' => $quote->id,
                'status' => SalesOrderStatus::Draft->value,
                'stock_status' => SalesOrder::STOCK_NOT_REQUIRED,
                'currency' => $quote->currency,
                'subtotal' => '0.00',
                'tax_total' => '0.00',
                'total' => '0.00',
                'expected_delivery_date' => is_string($expected) && $expected !== '' ? $expected : null,
                'notes' => is_string($data['notes'] ?? null) && $data['notes'] !== '' ? $data['notes'] : $quote->notes,
            ]);

            foreach ($quoteLines as $quoteLine) {
                /** @var SalesOrderLine $line */
                $line = SalesOrderLine::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $quoteLine->product_id,
                    'sku' => $quoteLine->sku,
                    'name' => $quoteLine->name,
                    'unit_id' => $quoteLine->unit_id,
                    'warehouse_id' => is_string($warehouse) && trim($warehouse) !== '' ? trim($warehouse) : null,
                    'is_storable' => (bool) $quoteLine->is_storable,
                    'quantity' => $quoteLine->quantity,
                    'delivered_quantity' => '0.000',
                    'unit_price' => $quoteLine->unit_price,
                    'tax_rate' => $quoteLine->tax_rate,
                    'total_excl_tax' => $quoteLine->total_excl_tax,
                    'total_tax' => $quoteLine->total_tax,
                    'total_incl_tax' => $quoteLine->total_incl_tax,
                    'reservation_status' => SalesOrderLine::RESERVATION_NONE,
                ]);
            }

            $this->totals->recalculateOrder($order);

            $quote->converted_order_id = $order->id;
            $quote->save();

            $order->refresh();

            $this->events->publish(new OrderCreated(
                $order->id,
                $order->number,
                $order->customer_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('sales.quote.converted', 'afreesales_quote', $quote->id, [
                'after' => ['converted_order_id' => $order->id],
            ]);
            $this->audit->record('sales.order.created', 'afreesales_order', $order->id, [
                'after' => $order->only(['number', 'customer_id', 'quote_id', 'status', 'currency', 'total']),
            ]);

            return $order;
        });
    }
}
