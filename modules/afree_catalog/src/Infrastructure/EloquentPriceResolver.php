<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Base\Contracts\Money\Money;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Contracts\Exceptions\ProductNotSellable;
use Afree\Catalog\Contracts\Services\PriceResolver;
use Afree\Catalog\Domain\PriceCalculator;
use Afree\Catalog\Domain\ProductStatus;
use DateTimeImmutable;

/**
 * Price order: customer price list, then generic price list (highest quantity
 * tier reached), then the product's standard price. The best active
 * promotion of the day is then applied on top.
 */
final class EloquentPriceResolver implements PriceResolver
{
    public function __construct(private readonly PriceCalculator $priceCalculator) {}

    public function resolve(PriceResolutionRequest $request): ResolvedPrice
    {
        $product = Product::query()->with('taxRate')->find($request->productId);

        if (! $product instanceof Product) {
            throw ProductNotFound::withId($request->productId);
        }

        if ($product->status !== ProductStatus::Active->value) {
            throw ProductNotSellable::becauseArchived($product->id);
        }

        $pricingDate = ($request->at ?? new DateTimeImmutable('today'))->format('Y-m-d');
        $currency = strtoupper($request->currency ?? $product->currency);
        $taxRate = (string) $product->taxRate->rate;

        $bestPriceListItem = $this->findBestPriceListItem($product, $request, $currency, $pricingDate);

        $basePrice = $bestPriceListItem === null
            ? Money::of((string) $product->sale_price, $product->currency)
            : Money::of((string) $bestPriceListItem->unit_price, $currency);
        $source = $bestPriceListItem === null ? ResolvedPrice::SOURCE_PRODUCT : ResolvedPrice::SOURCE_PRICE_LIST;
        $priceListId = $bestPriceListItem?->price_list_id;

        $bestPromotion = $this->findBestPromotion($product, $pricingDate);

        if ($bestPromotion === null) {
            return new ResolvedPrice($product->id, $basePrice->amount(), $basePrice->currency(), $taxRate, $source, $priceListId);
        }

        $discountedPrice = $this->priceCalculator->priceAfterDiscount($basePrice, (string) $bestPromotion->discount_percent);

        return new ResolvedPrice(
            productId: $product->id,
            unitPrice: $discountedPrice->amount(),
            currency: $discountedPrice->currency(),
            taxRate: $taxRate,
            source: ResolvedPrice::SOURCE_PROMOTION,
            priceListId: $priceListId,
            promotionId: $bestPromotion->id,
        );
    }

    private function findBestPriceListItem(Product $product, PriceResolutionRequest $request, string $currency, string $pricingDate): ?PriceListItem
    {
        $candidateItems = PriceListItem::query()
            ->with('priceList')
            ->where('product_id', $product->id)
            ->whereHas('priceList', static function ($priceListQuery) use ($request, $currency, $pricingDate): void {
                $priceListQuery->where('is_active', true)
                    ->where('currency', $currency)
                    ->where(static fn ($customerQuery) => $customerQuery->whereNull('customer_id')->orWhere('customer_id', $request->customerId))
                    ->where(static fn ($fromQuery) => $fromQuery->whereNull('valid_from')->orWhere('valid_from', '<=', $pricingDate))
                    ->where(static fn ($untilQuery) => $untilQuery->whereNull('valid_until')->orWhere('valid_until', '>=', $pricingDate));
            })
            ->get()
            ->filter(static fn (PriceListItem $item): bool => bccomp((string) $item->minimum_quantity, $request->quantity, 3) <= 0)
            ->all();

        usort($candidateItems, static function (PriceListItem $first, PriceListItem $second): int {
            $firstIsForCustomer = $first->priceList->customer_id !== null;
            $secondIsForCustomer = $second->priceList->customer_id !== null;

            if ($firstIsForCustomer !== $secondIsForCustomer) {
                return $firstIsForCustomer ? -1 : 1;
            }

            return bccomp((string) $second->minimum_quantity, (string) $first->minimum_quantity, 3);
        });

        return $candidateItems[0] ?? null;
    }

    private function findBestPromotion(Product $product, string $pricingDate): ?Promotion
    {
        return Promotion::query()
            ->where('is_active', true)
            ->where('starts_on', '<=', $pricingDate)
            ->where('ends_on', '>=', $pricingDate)
            ->where(static function ($targetQuery) use ($product): void {
                $targetQuery->where('product_id', $product->id);

                if ($product->category_id !== null) {
                    $targetQuery->orWhere('category_id', $product->category_id);
                }
            })
            ->orderByDesc('discount_percent')
            ->first();
    }
}
