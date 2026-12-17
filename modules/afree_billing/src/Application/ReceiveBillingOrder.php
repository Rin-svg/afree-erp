<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Billing\Contracts\Events\OrderReceived;
use Afree\Billing\Domain\BillingConflict;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Domain\BillingOrderStatus;
use Afree\Billing\Infrastructure\BillingOrderLine;
use Afree\Billing\Infrastructure\BillingReceipt;
use Afree\Billing\Infrastructure\BillingReceiptLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Records a goods receipt against an approved order, for all or part of the
 * ordered quantities. Each received quantity moves from the ordered lines
 * to the receipt lines; a line can never be over-received. When every line
 * is fully received, the order becomes "received".
 */
final class ReceiveBillingOrder
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly BillingRecords $records,
        private readonly BillingAmounts $amounts,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
        private readonly BillingStock $stock,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input: lines[], received_at, note
     *
     * @throws BillingInvalid
     * @throws BillingConflict
     */
    public function __invoke(string $orderId, array $data): BillingReceipt
    {
        return $this->database->transaction(function () use ($orderId, $data): BillingReceipt {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canReceive()) {
                throw BillingConflict::order($order->id, $order->status, 'receive');
            }

            $requested = $this->requestedLines($data['lines'] ?? null);

            /** @var array<string, BillingOrderLine> $orderLines */
            $orderLines = BillingOrderLine::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
                ->all();

            $planned = [];

            foreach ($requested as $orderLineId => $quantity) {
                $line = $orderLines[$orderLineId] ?? throw BillingInvalid::unknownOrderLine($orderLineId);
                $remaining = $line->remainingQuantity();

                if (bccomp($quantity, $remaining, 3) > 0) {
                    throw BillingInvalid::exceedsRemaining($orderLineId, $remaining);
                }

                $planned[$orderLineId] = ['line' => $line, 'quantity' => $quantity];
            }

            $receivedAt = $this->receivedAt($data['received_at'] ?? null);
            $number = $this->numberer->next(new SequenceDefinition('billing.receipt', 'BR', SequenceReset::Yearly), $receivedAt);

            /** @var BillingReceipt $receipt */
            $receipt = BillingReceipt::query()->create([
                'order_id' => $order->id,
                'number' => $number,
                'received_at' => $receivedAt,
                'note' => $data['note'] ?? null,
            ]);

            $receivedLines = [];
            $stockLines = [];

            foreach ($planned as $orderLineId => $entry) {
                $line = $entry['line'];
                $quantity = $entry['quantity'];

                BillingReceiptLine::query()->create([
                    'receipt_id' => $receipt->id,
                    'order_line_id' => $line->id,
                    'quantity' => $quantity,
                ]);

                $line->received_quantity = bcadd((string) $line->received_quantity, $quantity, 3);
                $line->save();
                $receivedLines[] = ['order_line_id' => $line->id, 'quantity' => $quantity];
                $stockLines[] = ['product_id' => (string) $line->product_id, 'quantity' => $quantity];
            }

            $remainingLines = BillingOrderLine::query()->where('order_id', $order->id)->get();
            $complete = $remainingLines->every(static fn (BillingOrderLine $line): bool => $line->isFullyReceived());

            if ($complete) {
                $order->status = BillingOrderStatus::Received->value;
                $order->received_at = Carbon::now();
                $order->save();
            }

            // Stock entry through afree_inventory when the module is active.
            $this->stock->receive($receipt, $stockLines);

            $this->events->publish(new OrderReceived(
                $order->id,
                $order->number,
                $receipt->id,
                $receipt->number,
                $order->status,
            ));

            $this->audit->record('billing.order.received', 'afreebilling_order', $order->id, [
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
     * @throws BillingInvalid
     */
    private function requestedLines(mixed $lines): array
    {
        if (! is_array($lines) || $lines === []) {
            throw BillingInvalid::nothingToReceive();
        }

        $requested = [];

        foreach ($lines as $entry) {
            if (! is_array($entry)) {
                throw BillingInvalid::nothingToReceive();
            }

            $orderLineId = is_string($entry['order_line_id'] ?? null) ? trim($entry['order_line_id']) : '';

            if ($orderLineId === '') {
                throw BillingInvalid::unknownOrderLine('');
            }

            if (isset($requested[$orderLineId])) {
                throw BillingInvalid::duplicateReceiptLine($orderLineId);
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
