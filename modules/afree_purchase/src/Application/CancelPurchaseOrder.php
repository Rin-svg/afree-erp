<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Purchase\Contracts\Events\OrderCancelled;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Cancels a draft, submitted or approved order. An order that already
 * received goods stays approved: it can be closed after the remaining
 * quantities arrive.
 */
final class CancelPurchaseOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, ?string $reason = null): PurchaseOrder
    {
        return $this->database->transaction(function () use ($orderId, $reason): PurchaseOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canCancel()) {
                throw PurchaseConflict::order($order->id, $order->status, 'cancel');
            }

            if (PurchaseOrderLine::query()->where('order_id', $order->id)->where('received_quantity', '>', 0)->exists()) {
                throw PurchaseConflict::alreadyReceived($order->id);
            }

            $reason = $reason !== null ? trim($reason) : '';
            $before = $order->status;
            $order->status = PurchaseOrderStatus::Cancelled->value;
            $order->cancel_reason = $reason !== '' ? $reason : null;
            $order->cancelled_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderCancelled($order->id, $order->number, $order->cancel_reason));

            $this->audit->record('purchase.order.cancelled', 'afreepurchase_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'cancel_reason' => $order->cancel_reason],
            ]);

            return $order;
        });
    }
}
