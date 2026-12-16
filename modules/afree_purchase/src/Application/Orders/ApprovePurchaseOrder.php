<?php

declare(strict_types=1);

namespace Afree\Purchase\Application\Orders;

use Afree\Purchase\Contracts\Events\PurchaseOrderApproved;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use DateTimeImmutable;
use DomainException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

final class ApprovePurchaseOrder
{
    public function __construct(
        private readonly Dispatcher $events,
    ) {}

    public function handle(
        string $organizationId,
        string $orderId,
        string $approvedBy,
    ): PurchaseOrder {
        /** @var PurchaseOrder $order */
        $order = DB::transaction(function () use (
            $organizationId,
            $orderId,
            $approvedBy,
        ): PurchaseOrder {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->created_by !== null && $order->created_by === $approvedBy) {
                throw new DomainException('The creator of a purchase order cannot approve it.');
            }

            $currentStatus = $order->status instanceof PurchaseOrderStatus
                ? $order->status
                : PurchaseOrderStatus::from((string) $order->status);

            $allowedFrom = [
                PurchaseOrderStatus::Draft,
                PurchaseOrderStatus::PendingApproval,
            ];

            if (! in_array($currentStatus, $allowedFrom, true)) {
                throw new DomainException(
                    sprintf('Cannot approve purchase order from status "%s".', $currentStatus->value)
                );
            }

            $order->update([
                'status' => PurchaseOrderStatus::Approved->value,
                'approved_by' => $approvedBy,
                'approved_at' => now(),
            ]);

            return $order->fresh(['lines']) ?? $order;
        });

        $this->events->dispatch(new PurchaseOrderApproved(
            orderId: (string) $order->id,
            approvedBy: $approvedBy,
            occurredAt: new DateTimeImmutable,
        ));

        return $order;
    }
}
