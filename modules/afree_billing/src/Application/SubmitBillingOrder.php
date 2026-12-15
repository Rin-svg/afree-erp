<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Billing\Contracts\Events\OrderSubmitted;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Submits a draft order for approval. It must contain at least one line. */
final class SubmitBillingOrder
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

            if (! $order->statusEnum()->canSubmit()) {
                throw BillingConflict::order($order->id, $order->status, 'submit');
            }

            if (! BillingOrderLine::query()->where('order_id', $order->id)->exists()) {
                throw BillingInvalid::noLines();
            }

            $before = $order->status;
            $order->status = BillingOrderStatus::Submitted->value;
            $order->submitted_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderSubmitted(
                $order->id,
                $order->number,
                $order->supplier_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('billing.order.submitted', 'afreebilling_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'submitted_at' => $order->submitted_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
