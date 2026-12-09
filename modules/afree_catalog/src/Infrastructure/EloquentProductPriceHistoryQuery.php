<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use DateTimeImmutable;

/** Lit les lignes "created" et "price_changed", les seules qui portent sale_price_after. */
final class EloquentProductPriceHistoryQuery implements ProductPriceHistoryQuery
{
    public function priceChangesOfProduct(string $productId): array
    {
        $priceLines = ProductHistoryLine::query()
            ->where('product_id', $productId)
            ->whereNotNull('sale_price_after')
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        $priceChanges = [];
        $previousSalePrice = null;
        foreach ($priceLines as $priceLine) {
            $salePriceAfter = (string) $priceLine->sale_price_after;
            $priceChanges[] = new PriceChangeSummary(
                productId: $priceLine->product_id,
                oldSalePrice: $previousSalePrice,
                newSalePrice: $salePriceAfter,
                currency: (string) $priceLine->currency,
                changedAt: DateTimeImmutable::createFromInterface($priceLine->occurred_at),
                actorId: $priceLine->actor_id,
            );
            $previousSalePrice = $salePriceAfter;
        }

        return $priceChanges;
    }

    public function salePriceAt(string $productId, DateTimeImmutable $date): ?string
    {
        $lastPriceLineBeforeDate = ProductHistoryLine::query()
            ->where('product_id', $productId)
            ->whereNotNull('sale_price_after')
            ->where('occurred_at', '<=', $date)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();

        return $lastPriceLineBeforeDate === null ? null : (string) $lastPriceLineBeforeDate->sale_price_after;
    }
}
