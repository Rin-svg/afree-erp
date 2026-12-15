<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\OrderCancelled;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Cancels a draft, submitted or approved order. An order that already
 * received goods stays approved: it can be closed after the remaining
 * quantities arrive.
 */
final class CancelBillingOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $orderId, ?string $reason = null): BillingOrder
    {
        return $this->database->transaction(function () use ($orderId, $reason): BillingOrder {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canCancel()) {
                throw BillingConflict::order($order->id, $order->status, 'cancel');
            }

            if (BillingOrderLine::query()->where('order_id', $order->id)->where('received_quantity', '>', 0)->exists()) {
                throw BillingConflict::alreadyReceived($order->id);
            }

            $reason = $reason !== null ? trim($reason) : '';
            $before = $order->status;
            $order->status = BillingOrderStatus::Cancelled->value;
            $order->cancel_reason = $reason !== '' ? $reason : null;
            $order->cancelled_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderCancelled($order->id, $order->number, $order->cancel_reason));

            $this->audit->record('billing.order.cancelled', 'afreebilling_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'cancel_reason' => $order->cancel_reason],
            ]);

            return $order;
        });
    }
}
