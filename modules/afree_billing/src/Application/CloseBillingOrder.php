<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\OrderClosed;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Closes a fully received billing order. */
final class CloseBillingOrder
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

            if (! $order->statusEnum()->canClose()) {
                throw BillingConflict::order($order->id, $order->status, 'close');
            }

            $before = $order->status;
            $order->status = BillingOrderStatus::Closed->value;
            $order->closed_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderClosed($order->id, $order->number));

            $this->audit->record('billing.order.closed', 'afreebilling_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'closed_at' => $order->closed_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
