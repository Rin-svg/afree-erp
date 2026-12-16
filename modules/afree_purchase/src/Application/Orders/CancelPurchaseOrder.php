<?php

declare(strict_types=1);

namespace Afree\Purchase\Application\Orders;

use Afree\Purchase\Contracts\Events\PurchaseOrderCancelled;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use DateTimeImmutable;
use DomainException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

final class CancelPurchaseOrder
{
    public function __construct(
        private readonly Dispatcher $events,
    ) {}

    public function handle(
        string $organizationId,
        string $orderId,
        ?string $reason = null,
    ): PurchaseOrder {
        /** @var PurchaseOrder $order */
        $order = DB::transaction(function () use (
            $organizationId,
            $orderId,
            $reason,
        ): PurchaseOrder {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($orderId);

            $currentStatus = $order->status instanceof PurchaseOrderStatus
                ? $order->status
                : PurchaseOrderStatus::from((string) $order->status);

            if ($currentStatus->isFinal()) {
                throw new DomainException(
                    sprintf('Cannot cancel purchase order from final status "%s".', $currentStatus->value)
                );
            }

            if ($currentStatus === PurchaseOrderStatus::PartiallyReceived) {
                throw new DomainException(
                    'Cannot cancel a purchase order that has already been partially received.'
                );
            }

            $order->update([
                'status' => PurchaseOrderStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $order->fresh(['lines']) ?? $order;
        });

        $this->events->dispatch(new PurchaseOrderCancelled(
            orderId: (string) $order->id,
            reason: $reason,
            occurredAt: new DateTimeImmutable,
        ));

        return $order;
    }
}
