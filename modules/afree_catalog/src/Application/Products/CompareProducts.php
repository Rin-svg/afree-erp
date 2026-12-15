<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Base\Contracts\Money\Money;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\PriceCalculator;
use Afree\Catalog\Infrastructure\Product;

/**
 * Puts 2 to 4 products side by side: prices excluding and including VAT,
 * margin, unit, category and every characteristic any of them has.
 */
final class CompareProducts
{
    public const int MINIMUM_PRODUCTS = 2;

    public const int MAXIMUM_PRODUCTS = 4;

    public function __construct(private readonly PriceCalculator $priceCalculator) {}

    /**
     * @param  list<string>  $productIds
     * @return array{products: list<array<string, mixed>>, characteristic_names: list<string>}
     */
    public function __invoke(array $productIds): array
    {
        $uniqueProductIds = array_values(array_unique($productIds));

        if (count($uniqueProductIds) < self::MINIMUM_PRODUCTS || count($uniqueProductIds) > self::MAXIMUM_PRODUCTS) {
            throw CatalogInvalid::compareCount(self::MINIMUM_PRODUCTS, self::MAXIMUM_PRODUCTS);
        }

        $foundProducts = Product::query()->with(['category', 'unit', 'taxRate'])->whereIn('id', $uniqueProductIds)->get();

        if ($foundProducts->count() !== count($uniqueProductIds)) {
            throw CatalogInvalid::compareCount(self::MINIMUM_PRODUCTS, self::MAXIMUM_PRODUCTS);
        }

        $characteristicNames = [];
        $comparedProducts = [];

        foreach ($uniqueProductIds as $productId) {
            /** @var Product $product */
            $product = $foundProducts->firstWhere('id', $productId);
            $salePrice = Money::of((string) $product->sale_price, $product->currency);
            $costPrice = Money::of((string) $product->cost_price, $product->currency);
            $taxRate = (string) $product->taxRate->rate;

            foreach (array_keys($product->characteristicList()) as $characteristicName) {
                $characteristicNames[$characteristicName] = true;
            }

            $comparedProducts[] = [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'type' => $product->type,
                'status' => $product->status,
                'category' => $product->category?->name,
                'unit' => $product->unit->name,
                'tax_rate' => $taxRate,
                'sale_price' => $salePrice->amount(),
                'sale_price_including_tax' => $this->priceCalculator->priceIncludingTax($salePrice, $taxRate)->amount(),
                'cost_price' => $costPrice->amount(),
                'margin' => $salePrice->minus($costPrice)->amount(),
                'currency' => $product->currency,
                'characteristics' => $product->characteristicList(),
            ];
        }

        return [
            'products' => $comparedProducts,
            'characteristic_names' => array_keys($characteristicNames),
        ];
    }
}
