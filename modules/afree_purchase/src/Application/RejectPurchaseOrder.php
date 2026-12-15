<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Purchase\Contracts\Events\OrderRejected;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseInvalid;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Rejects a submitted order. The reason is mandatory. */
final class RejectPurchaseOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, string $reason): PurchaseOrder
    {
        return $this->database->transaction(function () use ($orderId, $reason): PurchaseOrder {
            $reason = trim($reason);

            if ($reason === '') {
                throw PurchaseInvalid::missingRejectionReason();
            }

            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canDecide()) {
                throw PurchaseConflict::order($order->id, $order->status, 'reject');
            }

            $before = $order->status;
            $order->status = PurchaseOrderStatus::Rejected->value;
            $order->rejection_reason = $reason;
            $order->rejected_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderRejected($order->id, $order->number, $reason));

            $this->audit->record('purchase.order.rejected', 'afreepurchase_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'rejection_reason' => $reason],
            ]);

            return $order;
        });
    }
}
