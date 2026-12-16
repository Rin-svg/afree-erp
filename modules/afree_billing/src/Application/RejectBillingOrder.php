<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\OrderRejected;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Rejects a submitted order. The reason is mandatory. */
final class RejectBillingOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, string $reason): BillingOrder
    {
        return $this->database->transaction(function () use ($orderId, $reason): BillingOrder {
            $reason = trim($reason);

            if ($reason === '') {
                throw BillingInvalid::missingRejectionReason();
            }

            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canDecide()) {
                throw BillingConflict::order($order->id, $order->status, 'reject');
            }

            $before = $order->status;
            $order->status = BillingOrderStatus::Rejected->value;
            $order->rejection_reason = $reason;
            $order->rejected_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderRejected($order->id, $order->number, $reason));

            $this->audit->record('billing.order.rejected', 'afreebilling_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'rejection_reason' => $reason],
            ]);

            return $order;
        });
    }
}
