<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Pricing;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\Category;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\Promotion;

/** Plans a percentage discount on a product or a whole category, between two dates. */
final class CreatePromotion
{
    public function __construct(private readonly AuditTrail $auditTrail) {}

    /** @param array<string, mixed> $promotionData validated input */
    public function __invoke(array $promotionData): Promotion
    {
        $productId = isset($promotionData['product_id']) ? (string) $promotionData['product_id'] : null;
        $categoryId = isset($promotionData['category_id']) ? (string) $promotionData['category_id'] : null;

        if ($productId === null && $categoryId === null) {
            throw CatalogInvalid::promotionWithoutTarget();
        }

        if ($productId !== null && ! Product::query()->whereKey($productId)->exists()) {
            throw CatalogInvalid::unknownParentProduct();
        }

        if ($categoryId !== null && ! Category::query()->whereKey($categoryId)->exists()) {
            throw CatalogInvalid::unknownCategory();
        }

        if ((string) $promotionData['ends_on'] < (string) $promotionData['starts_on']) {
            throw CatalogInvalid::invalidPeriod();
        }

        $promotion = Promotion::query()->create([
            'name' => trim((string) $promotionData['name']),
            'product_id' => $productId,
            'category_id' => $categoryId,
            'discount_percent' => (string) $promotionData['discount_percent'],
            'starts_on' => (string) $promotionData['starts_on'],
            'ends_on' => (string) $promotionData['ends_on'],
            'is_active' => true,
        ]);

        $this->auditTrail->record('catalog.promotion.created', 'catalog_promotions', $promotion->id, [
            'after' => $promotion->only(['name', 'product_id', 'category_id', 'discount_percent', 'starts_on', 'ends_on']),
        ]);

        return $promotion;
    }
}
