<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Base\Contracts\Money\Money;
use Afree\Base\Contracts\Money\MoneyException;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Services\PriceResolver;
use Afree\Sales\Domain\SalesInvalid;

/**
 * Prices a quote or order line with the catalog contracts: the product comes
 * from ProductQuery and the price, promotion and tax rate from PriceResolver
 * (customer price list, then generic list, then product price). Without an
 * explicit unit price, the resolved price applies. Amounts use Money only.
 */
final class LineBuilder
{
    public function __construct(
        private readonly ProductCatalog $catalog,
        private readonly PriceResolver $prices,
        private readonly SalesAmounts $amounts,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input (product_id, quantity, unit_price)
     *
     * @throws SalesInvalid
     */
    public function price(string $customerId, string $currency, array $data, ?PricedLine $previous = null): PricedLine
    {
        $productId = is_string($data['product_id'] ?? null) && trim($data['product_id']) !== ''
            ? trim($data['product_id'])
            : ($previous->productId ?? throw SalesInvalid::missingProduct());

        $product = $this->catalog->assertSellable($productId);

        $quantity = array_key_exists('quantity', $data) && $data['quantity'] !== null && $data['quantity'] !== ''
            ? $this->amounts->quantity($data['quantity'])
            : ($previous->quantity ?? throw SalesInvalid::invalidQuantity('valeur obligatoire.'));

        $resolved = $this->resolve($product->id, $quantity, $customerId, $currency);

        if (strtoupper($resolved->currency) !== $currency) {
            throw SalesInvalid::currencyMismatch(strtoupper($resolved->currency), $currency);
        }

        if (array_key_exists('unit_price', $data) && $data['unit_price'] !== null && $data['unit_price'] !== '') {
            $unitPrice = $this->amounts->money($data['unit_price'], $currency);
        } elseif ($previous !== null) {
            $unitPrice = Money::of($previous->unitPrice, $currency);
        } else {
            try {
                $unitPrice = Money::of($resolved->unitPrice, $currency);
            } catch (MoneyException $e) {
                throw SalesInvalid::invalidAmount($e->getMessage());
            }
        }

        $taxRate = $this->taxRate($resolved->taxRate);
        $totalExclTax = $unitPrice->multipliedBy($quantity);
        $totalTax = $totalExclTax->multipliedBy(bcdiv($taxRate, '100', 6));
        $totalInclTax = $totalExclTax->plus($totalTax);

        return new PricedLine(
            productId: $product->id,
            sku: $product->sku,
            name: $product->name,
            unitId: $product->unitId,
            isStorable: $product->isStorable(),
            quantity: $quantity,
            unitPrice: $unitPrice->amount(),
            taxRate: $taxRate,
            totalExclTax: $totalExclTax->amount(),
            totalTax: $totalTax->amount(),
            totalInclTax: $totalInclTax->amount(),
        );
    }

    private function resolve(string $productId, string $quantity, string $customerId, string $currency): ResolvedPrice
    {
        try {
            return $this->prices->resolve(new PriceResolutionRequest(
                productId: $productId,
                quantity: $quantity,
                customerId: $customerId,
                currency: $currency,
            ));
        } catch (ProductNotFound) {
            throw SalesInvalid::unknownProduct($productId);
        } catch (ProductNotSellable) {
            throw SalesInvalid::archivedProduct($productId);
        }
    }

    private function taxRate(string $rate): string
    {
        $rate = trim($rate);

        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $rate) !== 1) {
            throw SalesInvalid::invalidTaxRate($rate);
        }

        $normalized = bcadd($rate, '0', 4);

        if (bccomp($normalized, '100', 4) > 0) {
            throw SalesInvalid::invalidTaxRate($rate);
        }

        return $normalized;
    }
}
