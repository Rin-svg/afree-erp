<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Infrastructure\SalesOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Updates the header of a draft order (customer, expected date, notes). */
final class UpdateOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly CustomerCheck $customers,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $orderId, array $data): SalesOrder
    {
        return $this->database->transaction(function () use ($orderId, $data): SalesOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->isEditable()) {
                throw SalesConflict::order($order->id, $order->status, 'update');
            }

            $before = $order->only(['customer_id', 'expected_delivery_date', 'notes']);

            if (is_string($data['customer_id'] ?? null) && $data['customer_id'] !== '') {
                $customer = $this->customers->assertActiveCustomer($data['customer_id']);
                $order->customer_id = $customer->id;
                $order->customer_name = $customer->name;
            }

            if (array_key_exists('expected_delivery_date', $data)) {
                $order->expected_delivery_date = is_string($data['expected_delivery_date']) && $data['expected_delivery_date'] !== ''
                    ? Carbon::parse($data['expected_delivery_date'])
                    : null;
            }

            if (array_key_exists('notes', $data)) {
                $order->notes = is_string($data['notes']) && $data['notes'] !== '' ? $data['notes'] : null;
            }

            $order->save();

            $this->audit->record('sales.order.updated', 'afreesales_order', $order->id, [
                'before' => $before,
                'after' => $order->only(['customer_id', 'expected_delivery_date', 'notes']),
            ]);

            return $order;
        });
    }
}
