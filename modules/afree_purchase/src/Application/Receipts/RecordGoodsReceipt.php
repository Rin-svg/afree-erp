<?php

declare(strict_types=1);

namespace Afree\Purchase\Application\Receipts;

use Afree\Purchase\Contracts\Events\GoodsReceived;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Afree\Purchase\Infrastructure\PurchaseReceipt;
use DateTimeImmutable;
use DomainException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RecordGoodsReceipt
{
    public function __construct(
        private readonly Dispatcher $events,
        private readonly Container $container,
    ) {}

    /**
     * @param array<int, array{
     *     order_line_id: string,
     *     quantity_received: float|string
     * }> $receivedLines
     */
    public function handle(
        string $organizationId,
        string $orderId,
        string $reference,
        string $receivedOn,
        array $receivedLines,
        string $warehouseId = '',
        ?string $receivedBy = null,
        ?string $notes = null,
    ): PurchaseReceipt {
        if (trim($reference) === '') {
            throw new InvalidArgumentException('Receipt reference is required.');
        }

        if ($receivedLines === []) {
            throw new InvalidArgumentException('At least one received line is required.');
        }

        /** @var array{receipt: PurchaseReceipt, isComplete: bool} $result */
        $result = DB::transaction(function () use (
            $organizationId,
            $orderId,
            $reference,
            $receivedOn,
            $receivedLines,
            $receivedBy,
            $notes,
        ): array {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()
                ->where('organization_id', $organizationId)
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($orderId);

            $currentStatus = $order->status instanceof PurchaseOrderStatus
                ? $order->status
                : PurchaseOrderStatus::from((string) $order->status);

            $canReceive = in_array($currentStatus, [
                PurchaseOrderStatus::Approved,
                PurchaseOrderStatus::PartiallyReceived,
            ], true);

            if (! $canReceive) {
                throw new DomainException(
                    sprintf(
                        'Cannot record goods receipt when order status is "%s".',
                        $currentStatus->value
                    )
                );
            }

            /** @var array<string, PurchaseOrderLine> $linesById */
            $linesById = $order->lines->keyBy('id')->all();

            /** @var PurchaseReceipt $receipt */
            $receipt = PurchaseReceipt::query()->create([
                'organization_id' => $order->organization_id,
                'order_id' => $order->id,
                'reference' => trim($reference),
                'received_on' => $receivedOn,
                'received_by' => $receivedBy,
                'notes' => $notes,
            ]);

            foreach ($receivedLines as $item) {
                $lineId = (string) ($item['order_line_id'] ?? '');
                $qtyToReceive = (float) ($item['quantity_received'] ?? 0);

                if ($qtyToReceive <= 0.0) {
                    throw new InvalidArgumentException(
                        'Received quantity must be greater than zero.'
                    );
                }

                if (! isset($linesById[$lineId])) {
                    throw new InvalidArgumentException(
                        "Order line {$lineId} does not belong to order {$order->id}."
                    );
                }

                $orderLine = $linesById[$lineId];
                $ordered = (float) $orderLine->quantity_ordered;
                $alreadyReceived = (float) $orderLine->quantity_received;
                $newReceived = round($alreadyReceived + $qtyToReceive, 3);

                if ($newReceived > round($ordered + 0.0001, 3)) {
                    throw new DomainException(
                        sprintf(
                            'Cannot receive %.3f for line %s; ordered is %.3f and received is %.3f.',
                            $qtyToReceive,
                            $lineId,
                            $ordered,
                            $alreadyReceived
                        )
                    );
                }

                $receipt->lines()->create([
                    'organization_id' => $order->organization_id,
                    'order_line_id' => $orderLine->id,
                    'quantity_received' => number_format($qtyToReceive, 3, '.', ''),
                ]);

                $orderLine->update([
                    'quantity_received' => number_format(
                        min($ordered, $newReceived),
                        3,
                        '.',
                        ''
                    ),
                ]);
            }

            $order->refresh()->load('lines');

            $allLinesComplete = $order->lines->every(
                static fn (PurchaseOrderLine $line): bool =>
                    (float) $line->quantity_received >= (float) $line->quantity_ordered
            );

            $order->update([
                'status' => $allLinesComplete
                    ? PurchaseOrderStatus::Received->value
                    : PurchaseOrderStatus::PartiallyReceived->value,
            ]);

            $stockReceiverClass = 'Afree\\Inventory\\Contracts\\Services\\StockReceiver';

            if ($this->container->bound($stockReceiverClass)) {
                $stockReceiver = $this->container->make($stockReceiverClass);

                if (method_exists($stockReceiver, 'receiveFromPurchase')) {
                    $stockReceiver->receiveFromPurchase($order, $receipt);
                }
            }

            return [
                'receipt' => $receipt->load('lines'),
                'isComplete' => $allLinesComplete,
            ];
        });

        /** @var PurchaseReceipt $receipt */
        $receipt = $result['receipt'];

        $this->events->dispatch(new GoodsReceived(
            orderId: (string) $receipt->order_id,
            receiptId: (string) $receipt->id,
            warehouseId: $warehouseId,
            isComplete: $result['isComplete'],
            occurredAt: new DateTimeImmutable,
        ));

        return $receipt;
    }
}
