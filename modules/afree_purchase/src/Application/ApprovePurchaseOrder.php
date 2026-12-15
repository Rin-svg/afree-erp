<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Purchase\Contracts\Events\OrderApproved;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Approves a submitted order, which may then be received. */
final class ApprovePurchaseOrder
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

            if (! $order->statusEnum()->canDecide()) {
                throw PurchaseConflict::order($order->id, $order->status, 'approve');
            }

            $before = $order->status;
            $order->status = PurchaseOrderStatus::Approved->value;
            $order->approved_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderApproved(
                $order->id,
                $order->number,
                $order->supplier_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('purchase.order.approved', 'afreepurchase_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'approved_at' => $order->approved_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
