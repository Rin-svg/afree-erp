<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\OrderApproved;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Approves a submitted order, which may then be received. */
final class ApproveBillingOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId): BillingOrder
    {
        return $this->database->transaction(function () use ($orderId): BillingOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canDecide()) {
                throw BillingConflict::order($order->id, $order->status, 'approve');
            }

            $before = $order->status;
            $order->status = BillingOrderStatus::Approved->value;
            $order->approved_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderApproved(
                $order->id,
                $order->number,
                $order->supplier_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('billing.order.approved', 'afreebilling_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'approved_at' => $order->approved_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
