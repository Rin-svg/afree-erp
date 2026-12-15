<?php

declare(strict_types=1);

namespace Afree\Reporting\Application\Ingestion;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Reporting\Infrastructure\FactSale;
use Illuminate\Support\Carbon;

/** Transforme une commande validée en lignes de faits de vente. */
final class SalesFacts
{
    public function recordOrderValidated(EventEnvelope $event): void
    {
        $order = PayloadReader::of($event);
        $orderId = $order->string('order_id');
        $orderNumber = $order->string('order_number');
        $customerId = $order->optionalString('customer_id');
        $customerName = $order->string('customer_name');
        $currency = $order->currency();
        $occurredOn = $order->date('validated_at');

        foreach ($order->list('lines') as $index => $line) {
            $reader = PayloadReader::ofArray($event->name.'.lines', $line);

            FactSale::query()->create([
                'message_id' => $event->messageId,
                'line_no' => $index + 1,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'product_id' => $reader->optionalString('product_id'),
                'product_name' => $reader->string('product_name'),
                'quantity' => $reader->decimal('quantity', 3),
                'amount_excl_tax' => $reader->decimal('total_excl_tax'),
                'currency' => $currency,
                'occurred_on' => $occurredOn,
                'recorded_at' => Carbon::now(),
            ]);
        }
    }
}
