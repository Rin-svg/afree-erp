<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Catalog\Application\Events\CatalogEventFactory;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Infrastructure\Product;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates an active product. The row, the ProductCreated event (outbox) and
 * the audit entry are written in one transaction.
 */
final class CreateProduct
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $eventPublisher,
        private readonly AuditTrail $auditTrail,
        private readonly CatalogEventFactory $catalogEventFactory,
        private readonly ProductReferenceGuard $productReferenceGuard,
    ) {}

    /** @param array<string, mixed> $productData validated input */
    public function __invoke(array $productData, ?string $actorId = null): Product
    {
        return $this->database->transaction(function () use ($productData, $actorId): Product {
            $sku = trim((string) $productData['sku']);
            $categoryId = isset($productData['category_id']) ? (string) $productData['category_id'] : null;
            $parentProductId = isset($productData['parent_product_id']) ? (string) $productData['parent_product_id'] : null;

            $this->productReferenceGuard->ensureSkuIsFree($sku);
            $this->productReferenceGuard->ensureUnitExists((string) $productData['unit_id']);
            $this->productReferenceGuard->ensureTaxRateExists((string) $productData['tax_rate_id']);
            $this->productReferenceGuard->ensureCategoryExists($categoryId);
            $this->productReferenceGuard->ensureParentCanHaveVariants($parentProductId);

            $product = Product::query()->create([
                'sku' => $sku,
                'name' => trim((string) $productData['name']),
                'description' => $productData['description'] ?? null,
                'type' => (string) $productData['type'],
                'status' => ProductStatus::Active->value,
                'category_id' => $categoryId,
                'unit_id' => (string) $productData['unit_id'],
                'tax_rate_id' => (string) $productData['tax_rate_id'],
                'sale_price' => (string) $productData['sale_price'],
                'cost_price' => (string) ($productData['cost_price'] ?? '0'),
                'currency' => strtoupper((string) ($productData['currency'] ?? 'XAF')),
                'barcode' => $productData['barcode'] ?? null,
                'parent_product_id' => $parentProductId,
                'characteristics' => $productData['characteristics'] ?? null,
            ]);
            $product->refresh();

            $this->eventPublisher->publish($this->catalogEventFactory->productCreated($product->toSummary(), $actorId));

            $this->auditTrail->record('catalog.product.created', 'catalog_products', $product->id, [
                'after' => $product->only(['sku', 'name', 'type', 'sale_price', 'cost_price', 'currency']),
            ]);

            return $product;
        });
    }
}
