<?php

declare(strict_types=1);

namespace Afree\Purchase\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Purchase\Contracts\Events\OrderReceived;
use Afree\Purchase\Domain\PurchaseConflict;
use Afree\Purchase\Domain\PurchaseInvalid;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrderLine;
use Afree\Purchase\Infrastructure\PurchaseReceipt;
use Afree\Purchase\Infrastructure\PurchaseReceiptLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Records a goods receipt against an approved order, for all or part of the
 * ordered quantities. Each received quantity moves from the ordered lines
 * to the receipt lines; a line can never be over-received. When every line
 * is fully received, the order becomes "received".
 */
final class ReceivePurchaseOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PurchaseRecords $records,
        private readonly PurchaseAmounts $amounts,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input: lines[], received_at, note
     *
     * @throws PurchaseInvalid
     * @throws PurchaseConflict
     */
    public function __invoke(string $orderId, array $data): PurchaseReceipt
    {
        return $this->database->transaction(function () use ($orderId, $data): PurchaseReceipt {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canReceive()) {
                throw PurchaseConflict::order($order->id, $order->status, 'receive');
            }

            $requested = $this->requestedLines($data['lines'] ?? null);

            /** @var array<string, PurchaseOrderLine> $orderLines */
            $orderLines = PurchaseOrderLine::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
                ->all();

            $planned = [];

            foreach ($requested as $orderLineId => $quantity) {
                $line = $orderLines[$orderLineId] ?? throw PurchaseInvalid::unknownOrderLine($orderLineId);
                $remaining = $line->remainingQuantity();

                if (bccomp($quantity, $remaining, 3) > 0) {
                    throw PurchaseInvalid::exceedsRemaining($orderLineId, $remaining);
                }

                $planned[$orderLineId] = ['line' => $line, 'quantity' => $quantity];
            }

            $receivedAt = $this->receivedAt($data['received_at'] ?? null);
            $number = $this->numberer->next(new SequenceDefinition('purchase.receipt', 'BR', SequenceReset::Yearly), $receivedAt);

            /** @var PurchaseReceipt $receipt */
            $receipt = PurchaseReceipt::query()->create([
                'order_id' => $order->id,
                'number' => $number,
                'received_at' => $receivedAt,
                'note' => $data['note'] ?? null,
            ]);

            $receivedLines = [];

            foreach ($planned as $orderLineId => $entry) {
                $line = $entry['line'];
                $quantity = $entry['quantity'];

                PurchaseReceiptLine::query()->create([
                    'receipt_id' => $receipt->id,
                    'order_line_id' => $line->id,
                    'quantity' => $quantity,
                ]);

                $line->received_quantity = bcadd((string) $line->received_quantity, $quantity, 3);
                $line->save();
                $receivedLines[] = ['order_line_id' => $line->id, 'quantity' => $quantity];
            }

            $remainingLines = PurchaseOrderLine::query()->where('order_id', $order->id)->get();
            $complete = $remainingLines->every(static fn (PurchaseOrderLine $line): bool => $line->isFullyReceived());

            if ($complete) {
                $order->status = PurchaseOrderStatus::Received->value;
                $order->received_at = Carbon::now();
                $order->save();
            }

            $this->events->publish(new OrderReceived(
                $order->id,
                $order->number,
                $receipt->id,
                $receipt->number,
                $order->status,
            ));

            $this->audit->record('purchase.order.received', 'afreepurchase_order', $order->id, [
                'after' => [
                    'receipt_id' => $receipt->id,
                    'receipt_number' => $receipt->number,
                    'status' => $order->status,
                    'lines' => $receivedLines,
                ],
            ]);

            return $receipt;
        });
    }

    /**
     * @return array<string, string> order line id => normalized quantity
     *
     * @throws PurchaseInvalid
     */
    private function requestedLines(mixed $lines): array
    {
        if (! is_array($lines) || $lines === []) {
            throw PurchaseInvalid::nothingToReceive();
        }

        $requested = [];

        foreach ($lines as $entry) {
            if (! is_array($entry)) {
                throw PurchaseInvalid::nothingToReceive();
            }

            $orderLineId = is_string($entry['order_line_id'] ?? null) ? trim($entry['order_line_id']) : '';

            if ($orderLineId === '') {
                throw PurchaseInvalid::unknownOrderLine('');
            }

            if (isset($requested[$orderLineId])) {
                throw PurchaseInvalid::duplicateReceiptLine($orderLineId);
            }

            $requested[$orderLineId] = $this->amounts->quantity($entry['quantity'] ?? null);
        }

        return $requested;
    }

    private function receivedAt(mixed $value): Carbon
    {
        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value);
        }

        return Carbon::now();
    }
}
