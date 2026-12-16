<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Sales\Contracts\Events\OrderCreated;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Creates a draft sales order directly (without a quote), with its customer
 * checked through the partners' contract and its lines priced through the
 * catalog contracts. The order number uses the gapless numbering of the core.
 */
final class CreateOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly CustomerCheck $customers,
        private readonly SalesAmounts $amounts,
        private readonly LineBuilder $lineBuilder,
        private readonly SalesTotals $totals,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): SalesOrder
    {
        return $this->database->transaction(function () use ($data): SalesOrder {
            $customer = $this->customers->assertActiveCustomer(is_string($data['customer_id'] ?? null) ? $data['customer_id'] : '');
            $currency = $this->amounts->currency($data['currency'] ?? null);
            $number = $this->numberer->next(new SequenceDefinition('sales.order', 'CMD', SequenceReset::Yearly), Carbon::now());
            $expected = $data['expected_delivery_date'] ?? null;

            /** @var SalesOrder $order */
            $order = SalesOrder::query()->create([
                'number' => $number,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'quote_id' => null,
                'status' => SalesOrderStatus::Draft->value,
                'stock_status' => SalesOrder::STOCK_NOT_REQUIRED,
                'currency' => $currency,
                'subtotal' => '0.00',
                'tax_total' => '0.00',
                'total' => '0.00',
                'expected_delivery_date' => is_string($expected) && $expected !== '' ? $expected : null,
                'notes' => is_string($data['notes'] ?? null) && $data['notes'] !== '' ? $data['notes'] : null,
            ]);

            $lines = $data['lines'] ?? [];

            if (is_array($lines)) {
                foreach ($lines as $lineData) {
                    if (! is_array($lineData)) {
                        throw SalesInvalid::missingProduct();
                    }

                    /** @var array<string, mixed> $lineData */
                    $priced = $this->lineBuilder->price($customer->id, $currency, $lineData);

                    /** @var SalesOrderLine $line */
                    $line = SalesOrderLine::query()->create([
                        'order_id' => $order->id,
                        'warehouse_id' => $this->warehouse($lineData['warehouse_id'] ?? null),
                        'reservation_status' => SalesOrderLine::RESERVATION_NONE,
                        ...$priced->lineValues(),
                    ]);
                }
            }

            $this->totals->recalculateOrder($order);
            $order->refresh();

            $this->events->publish(new OrderCreated(
                $order->id,
                $order->number,
                $order->customer_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('sales.order.created', 'afreesales_order', $order->id, [
                'after' => $order->only(['number', 'customer_id', 'status', 'currency', 'total']),
            ]);

            return $order;
        });
    }

    private function warehouse(mixed $warehouseId): ?string
    {
        return is_string($warehouseId) && trim($warehouseId) !== '' ? trim($warehouseId) : null;
    }
}
