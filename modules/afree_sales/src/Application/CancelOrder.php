<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Sales\Contracts\Events\OrderCancelled;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Infrastructure\SalesOrder;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Cancels a draft or validated order. An order that already has deliveries
 * cannot be cancelled. The cancellation is published so afree_inventory
 * releases the reservations of the order.
 */
final class CancelOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, ?string $reason = null): SalesOrder
    {
        return $this->database->transaction(function () use ($orderId, $reason): SalesOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canCancel()) {
                throw SalesConflict::order($order->id, $order->status, 'cancel');
            }

            if (SalesOrderLine::query()->where('order_id', $order->id)->where('delivered_quantity', '>', 0)->exists()) {
                throw SalesConflict::alreadyDelivered($order->id);
            }

            $reason = $reason !== null ? trim($reason) : '';
            $before = $order->status;
            $order->status = SalesOrderStatus::Cancelled->value;
            $order->cancel_reason = $reason !== '' ? $reason : null;
            $order->cancelled_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderCancelled($order->id, $order->number, $order->cancel_reason));

            $this->audit->record('sales.order.cancelled', 'afreesales_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'cancel_reason' => $order->cancel_reason],
            ]);

            return $order;
        });
    }
}
