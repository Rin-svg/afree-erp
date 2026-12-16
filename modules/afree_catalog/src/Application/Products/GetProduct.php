<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Infrastructure\Product;

final class GetProduct
{
    public function __invoke(string $productId): Product
    {
        $product = Product::query()->with(['category', 'unit', 'taxRate'])->find($productId);

        if (! $product instanceof Product) {
            throw ProductNotFound::withId($productId);
        }

        return $product;
    }
}
