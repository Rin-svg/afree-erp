<?php

declare(strict_types=1);

namespace Afree\Purchase\Application\Orders;

use Afree\Purchase\Contracts\Events\PurchaseOrderCreated;
use Afree\Purchase\Domain\PurchaseOrderStatus;
use Afree\Purchase\Infrastructure\PurchaseOrder;
use DateTimeImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreatePurchaseOrder
{
    public function __construct(
        private readonly Dispatcher $events,
    ) {}

    /**
     * @param array<int, array{
     *     product_id?: ?string,
     *     description: string,
     *     quantity_ordered: float|string,
     *     unit_price: float|string
     * }> $lines
     */
    public function handle(
        string $organizationId,
        string $reference,
        string $supplierId,
        string $supplierName,
        string $currency,
        array $lines,
        ?string $expectedDeliveryOn = null,
        ?string $notes = null,
        ?string $createdBy = null,
    ): PurchaseOrder {
        if (trim($organizationId) === '' || trim($reference) === '') {
            throw new InvalidArgumentException('Organization ID and reference are required.');
        }

        if (trim($supplierId) === '' || trim($supplierName) === '') {
            throw new InvalidArgumentException('Supplier ID and name are required.');
        }

        $normalizedCurrency = strtoupper(trim($currency));
        if (strlen($normalizedCurrency) !== 3) {
            throw new InvalidArgumentException('Currency must be a 3-letter ISO code.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('A purchase order must contain at least one line.');
        }

        $preparedLines = [];
        $orderTotal = 0.0;

        foreach ($lines as $line) {
            $description = trim((string) ($line['description'] ?? ''));
            $qty = (float) ($line['quantity_ordered'] ?? 0);
            $unitPrice = (float) ($line['unit_price'] ?? 0);

            if ($description === '') {
                throw new InvalidArgumentException('Order line description cannot be empty.');
            }

            if ($qty <= 0.0) {
                throw new InvalidArgumentException('Ordered quantity must be greater than zero.');
            }

            if ($unitPrice < 0.0) {
                throw new InvalidArgumentException('Unit price cannot be negative.');
            }

            $lineTotal = round($qty * $unitPrice, 2);
            $orderTotal = round($orderTotal + $lineTotal, 2);

            $preparedLines[] = [
                'product_id' => $line['product_id'] ?? null,
                'description' => $description,
                'quantity_ordered' => number_format($qty, 3, '.', ''),
                'quantity_received' => '0.000',
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'line_total' => number_format($lineTotal, 2, '.', ''),
            ];
        }

        $formattedTotal = number_format($orderTotal, 2, '.', '');

        /** @var PurchaseOrder $order */
        $order = DB::transaction(function () use (
            $organizationId,
            $reference,
            $supplierId,
            $supplierName,
            $normalizedCurrency,
            $formattedTotal,
            $expectedDeliveryOn,
            $notes,
            $createdBy,
            $preparedLines,
        ): PurchaseOrder {
            $order = PurchaseOrder::query()->create([
                'organization_id' => $organizationId,
                'reference' => trim($reference),
                'supplier_id' => $supplierId,
                'supplier_name' => trim($supplierName),
                'status' => PurchaseOrderStatus::Draft->value,
                'total_amount' => $formattedTotal,
                'currency' => $normalizedCurrency,
                'expected_delivery_on' => $expectedDeliveryOn,
                'notes' => $notes,
                'created_by' => $createdBy,
            ]);

            foreach ($preparedLines as $lineData) {
                $order->lines()->create([
                    'organization_id' => $organizationId,
                    ...$lineData,
                ]);
            }

            return $order->load('lines');
        });

        $this->events->dispatch(new PurchaseOrderCreated(
            orderId: (string) $order->id,
            reference: (string) $order->reference,
            supplierId: (string) $order->supplier_id,
            totalAmount: (string) $order->total_amount,
            currency: (string) $order->currency,
            occurredAt: new DateTimeImmutable(),
        ));

        return $order;
    }
}
