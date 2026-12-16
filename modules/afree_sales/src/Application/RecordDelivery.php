<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Numbering\DocumentNumberer;
use Afree\Base\Contracts\Numbering\SequenceDefinition;
use Afree\Base\Contracts\Numbering\SequenceReset;
use Afree\Sales\Contracts\Events\DeliveryRecorded;
use Afree\Sales\Domain\SalesConflict;
use Afree\Sales\Domain\SalesInvalid;
use Afree\Sales\Domain\SalesOrderStatus;
use Afree\Sales\Infrastructure\Delivery;
use Afree\Sales\Infrastructure\DeliveryLine;
use Afree\Sales\Infrastructure\SalesOrderLine;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;

/**
 * Records a delivery (partial or full) of a validated order. Each delivered
 * quantity updates the line; the order becomes partially_delivered, then
 * delivered once every line is fully delivered. The delivery number uses the
 * gapless numbering of the core.
 */
final class RecordDelivery
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly SalesRecords $records,
        private readonly SalesAmounts $amounts,
        private readonly DocumentNumberer $numberer,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (lines, delivered_at, note) */
    public function __invoke(string $orderId, array $data): Delivery
    {
        return $this->database->transaction(function () use ($orderId, $data): Delivery {
            $order = $this->records->order($orderId, lock: true);

            if (! $order->statusEnum()->canDeliver()) {
                throw SalesConflict::order($order->id, $order->status, 'deliver');
            }

            $inputLines = $data['lines'] ?? null;

            if (! is_array($inputLines) || $inputLines === []) {
                throw SalesInvalid::noLines();
            }

            $deliveredAtInput = $data['delivered_at'] ?? null;
            $deliveredAt = is_string($deliveredAtInput) && $deliveredAtInput !== ''
                ? Carbon::parse($deliveredAtInput)
                : Carbon::now();

            /** @var Delivery $delivery */
            $delivery = Delivery::query()->create([
                'order_id' => $order->id,
                'number' => $this->numberer->next(new SequenceDefinition('sales.delivery', 'BL', SequenceReset::Yearly), $deliveredAt),
                'delivered_at' => $deliveredAt,
                'note' => is_string($data['note'] ?? null) && $data['note'] !== '' ? $data['note'] : null,
            ]);

            $publishedLines = [];

            foreach ($inputLines as $inputLine) {
                if (! is_array($inputLine)) {
                    throw SalesInvalid::noLines();
                }

                /** @var array<string, mixed> $inputLine */
                $lineId = is_string($inputLine['order_line_id'] ?? null) ? $inputLine['order_line_id'] : '';
                $quantity = $this->amounts->quantity($inputLine['quantity'] ?? null);
                $line = $this->records->orderLine($order, $lineId, lock: true);

                if (bccomp(bcadd((string) $line->delivered_quantity, $quantity, 3), (string) $line->quantity, 3) > 0) {
                    throw SalesInvalid::overDelivery($line->id);
                }

                $line->delivered_quantity = bcadd((string) $line->delivered_quantity, $quantity, 3);
                $line->save();

                /** @var DeliveryLine $deliveryLine */
                $deliveryLine = DeliveryLine::query()->create([
                    'delivery_id' => $delivery->id,
                    'order_line_id' => $line->id,
                    'quantity' => $quantity,
                ]);

                $publishedLines[] = [
                    'order_line_id' => $line->id,
                    'product_id' => $line->product_id,
                    'quantity' => $deliveryLine->quantity,
                ];
            }

            $lines = SalesOrderLine::query()->where('order_id', $order->id)->get();
            $fullyDelivered = $lines->every(static fn (SalesOrderLine $line): bool => $line->isFullyDelivered());

            $before = $order->status;
            $order->status = $fullyDelivered ? SalesOrderStatus::Delivered->value : SalesOrderStatus::PartiallyDelivered->value;

            if ($fullyDelivered) {
                $order->delivered_at = Carbon::now();
            }

            $order->save();

            $this->events->publish(new DeliveryRecorded(
                deliveryId: $delivery->id,
                number: $delivery->number,
                orderId: $order->id,
                orderNumber: $order->number,
                lines: $publishedLines,
            ));

            $this->audit->record('sales.delivery.recorded', 'afreesales_delivery', $delivery->id, [
                'before' => ['order_status' => $before],
                'after' => ['order_id' => $order->id, 'number' => $delivery->number, 'order_status' => $order->status],
            ]);

            return $delivery;
        });
    }
}
