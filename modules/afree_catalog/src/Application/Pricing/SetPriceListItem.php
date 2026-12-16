<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Pricing;

use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\PriceList;
use Afree\Catalog\Infrastructure\PriceListItem;
use Afree\Catalog\Infrastructure\Product;

/** Adds a price (or replaces it) for one product and one quantity tier of a price list. */
final class SetPriceListItem
{
    public function __invoke(string $priceListId, string $productId, string $minimumQuantity, string $unitPrice): PriceListItem
    {
        if (! PriceList::query()->whereKey($priceListId)->exists()) {
            throw new CatalogInvalid('Liste de prix introuvable.', 'price_list_id');
        }

        if (! Product::query()->whereKey($productId)->exists()) {
            throw ProductNotFound::withId($productId);
        }

        $minimumQuantity = bcadd($minimumQuantity, '0', 3);

        return PriceListItem::query()->updateOrCreate(
            ['price_list_id' => $priceListId, 'product_id' => $productId, 'minimum_quantity' => $minimumQuantity],
            ['unit_price' => $unitPrice],
        );
    }
}
