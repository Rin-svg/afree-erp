<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Services\PriceResolver;

/** Faux de PriceResolver : même ordre de priorité que la vraie implémentation. */
final class InMemoryPriceResolver implements PriceResolver
{
    /** @var list<array{priceListId: string, productId: string, minimumQuantity: string, unitPrice: string, currency: string, customerId: ?string}> */
    private array $priceListPrices = [];

    public function __construct(
        private readonly InMemoryProductQuery $productQuery,
        private readonly InMemoryTaxRateQuery $taxRateQuery,
    ) {}

    public function addPriceListPrice(
        string $priceListId,
        string $productId,
        string $minimumQuantity,
        string $unitPrice,
        string $currency,
        ?string $customerId = null,
    ): self {
        $this->priceListPrices[] = [
            'priceListId' => $priceListId,
            'productId' => $productId,
            'minimumQuantity' => $minimumQuantity,
            'unitPrice' => $unitPrice,
            'currency' => $currency,
            'customerId' => $customerId,
        ];

        return $this;
    }

    public function resolve(PriceResolutionRequest $request): ResolvedPrice
    {
        $product = $this->productQuery->getById($request->productId);
        if (! $product->isSellable()) {
            throw ProductNotSellable::becauseArchived($product->id);
        }

        $currency = $request->currency ?? $product->currency;
        $taxRate = $this->taxRateQuery->findById($product->taxRateId)?->rate ?? '0.0000';
        $bestPriceListPrice = $this->findBestPriceListPrice($request, $currency);

        if ($bestPriceListPrice !== null) {
            return new ResolvedPrice(
                $product->id,
                $bestPriceListPrice['unitPrice'],
                $currency,
                $taxRate,
                ResolvedPrice::SOURCE_PRICE_LIST,
                $bestPriceListPrice['priceListId'],
            );
        }

        return new ResolvedPrice($product->id, $product->salePrice, $product->currency, $taxRate, ResolvedPrice::SOURCE_PRODUCT);
    }

    /** @return array{priceListId: string, productId: string, minimumQuantity: string, unitPrice: string, currency: string, customerId: ?string}|null */
    private function findBestPriceListPrice(PriceResolutionRequest $request, string $currency): ?array
    {
        $applicablePrices = array_filter(
            $this->priceListPrices,
            static fn (array $price): bool => $price['productId'] === $request->productId
                && $price['currency'] === $currency
                && ($price['customerId'] === null || $price['customerId'] === $request->customerId)
                && self::compareDecimalStrings($price['minimumQuantity'], $request->quantity) <= 0,
        );

        usort($applicablePrices, static function (array $first, array $second): int {
            $firstIsForCustomer = $first['customerId'] !== null;
            $secondIsForCustomer = $second['customerId'] !== null;
            if ($firstIsForCustomer !== $secondIsForCustomer) {
                return $firstIsForCustomer ? -1 : 1;
            }

            return self::compareDecimalStrings($second['minimumQuantity'], $first['minimumQuantity']);
        });

        return $applicablePrices[0] ?? null;
    }

    /** Compare deux nombres décimaux positifs écrits en texte, sans passer par float. */
    private static function compareDecimalStrings(string $firstNumber, string $secondNumber): int
    {
        [$firstIntegerPart, $firstDecimalPart] = array_pad(explode('.', $firstNumber, 2), 2, '');
        [$secondIntegerPart, $secondDecimalPart] = array_pad(explode('.', $secondNumber, 2), 2, '');

        $firstIntegerPart = ltrim($firstIntegerPart, '0');
        $secondIntegerPart = ltrim($secondIntegerPart, '0');
        if (strlen($firstIntegerPart) !== strlen($secondIntegerPart)) {
            return strlen($firstIntegerPart) <=> strlen($secondIntegerPart);
        }

        $decimalLength = max(strlen($firstDecimalPart), strlen($secondDecimalPart));

        return strcmp(
            $firstIntegerPart.str_pad($firstDecimalPart, $decimalLength, '0'),
            $secondIntegerPart.str_pad($secondDecimalPart, $decimalLength, '0'),
        ) <=> 0;
    }
}
