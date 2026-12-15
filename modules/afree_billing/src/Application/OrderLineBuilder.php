<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Billing\Domain\BillingInvalid;
use Afree\Billing\Infrastructure\BillingOrder;
use Afree\Billing\Infrastructure\BillingOrderLine;

/**
 * Builds or updates a draft order line: checks the product through the
 * catalog contract, keeps a snapshot of the SKU, name and unit, and computes
 * the line total with Money. Without an explicit unit price, the product's
 * cost price applies.
 */
final class OrderLineBuilder
{
    public function __construct(
        private readonly ProductCatalog $catalog,
        private readonly BillingAmounts $amounts,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function draftLine(BillingOrder $order, array $data, ?BillingOrderLine $line = null): BillingOrderLine
    {
        $productId = is_string($data['product_id'] ?? null) && trim($data['product_id']) !== ''
            ? trim($data['product_id'])
            : ($line->product_id ?? throw BillingInvalid::missingProduct());

        $product = $this->catalog->assertOrderable($productId);

        $quantity = array_key_exists('quantity', $data)
            ? $this->amounts->quantity($data['quantity'])
            : ($line !== null ? (string) $line->quantity : $this->amounts->quantity(null));

        if (array_key_exists('unit_price', $data) && $data['unit_price'] !== null && $data['unit_price'] !== '') {
            $unitPrice = $this->amounts->money($data['unit_price'], $order->currency);
        } elseif ($line !== null) {
            $unitPrice = Money::of((string) $line->unit_price, $order->currency);
        } else {
            try {
                $unitPrice = Money::of($product->costPrice, $order->currency);
            } catch (MoneyException $e) {
                throw BillingInvalid::invalidAmount($e->getMessage());
            }
        }

        $lineTotal = $unitPrice->multipliedBy($quantity);

        $values = [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'unit_id' => $product->unitId,
            'unit_price' => $unitPrice->amount(),
            'quantity' => $quantity,
            'line_total' => $lineTotal->amount(),
        ];

        if ($line === null) {
            /** @var BillingOrderLine $created */
            $created = BillingOrderLine::query()->create([...$values, 'received_quantity' => '0.000']);

            return $created;
        }

        $line->fill($values);
        $line->save();

        return $line;
    }
}
