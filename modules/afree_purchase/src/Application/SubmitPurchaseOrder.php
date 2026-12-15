<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Purchase\Contracts\Events\OrderSubmitted;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseInvalid;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/** Submits a draft order for approval. It must contain at least one line. */
final class SubmitPurchaseOrder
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

            if (! $order->statusEnum()->canSubmit()) {
                throw PurchaseConflict::order($order->id, $order->status, 'submit');
            }

            if (! PurchaseOrderLine::query()->where('order_id', $order->id)->exists()) {
                throw PurchaseInvalid::noLines();
            }

            $before = $order->status;
            $order->status = PurchaseOrderStatus::Submitted->value;
            $order->submitted_at = Carbon::now();
            $order->save();

            $this->events->publish(new OrderSubmitted(
                $order->id,
                $order->number,
                $order->supplier_id,
                $order->money()->amount(),
                $order->currency,
            ));

            $this->audit->record('purchase.order.submitted', 'afreepurchase_order', $order->id, [
                'before' => ['status' => $before],
                'after' => ['status' => $order->status, 'submitted_at' => $order->submitted_at->toIso8601String()],
            ]);

            return $order;
        });
    }
}
