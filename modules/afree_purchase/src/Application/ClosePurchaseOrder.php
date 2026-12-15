<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Purchase\Contracts\Events\OrderClosed;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Closes a fully received purchase order. */
final class ClosePurchaseOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId): PurchaseOrder
    {
        return $this->database->transaction(function () use ($orderId): PurchaseOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canClose()) {
                throw PurchaseConflict::order($order->id, $order->status, 'close');
            }

            $before = $order->status;
            $order->status = PurchaseOrderStatus::Closed->value;
            $order->closed_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderClosed($order->id, $order->number));

            $this->audit->record('purchase.order.closed', 'afreepurchase_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'closed_at' => $order->closed_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
