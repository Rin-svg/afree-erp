<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Catalog\Application\Events\CatalogEventFactory;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Domain\ProductAlreadyArchived;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Infrastructure\Product;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates an active product. Publishes ProductUpdated with only the changed
 * fields, and ProductPriceChanged when the sale price changes.
 */
final class UpdateProduct
{
    private const array EDITABLE_FIELDS = [
        'sku', 'name', 'description', 'type', 'category_id', 'unit_id', 'tax_rate_id',
        'sale_price', 'cost_price', 'currency', 'barcode', 'parent_product_id', 'characteristics',
    ];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $eventPublisher,
        private readonly AuditTrail $auditTrail,
        private readonly CatalogEventFactory $catalogEventFactory,
        private readonly ProductReferenceGuard $productReferenceGuard,
    ) {}

    /** @param array<string, mixed> $productData validated input, only the fields to change */
    public function __invoke(string $productId, array $productData, ?string $actorId = null): Product
    {
        return $this->database->transaction(function () use ($productId, $productData, $actorId): Product {
            $product = Product::query()->lockForUpdate()->find($productId);

            if (! $product instanceof Product) {
                throw ProductNotFound::withId($productId);
            }

            if ($product->status === ProductStatus::Archived->value) {
                throw ProductAlreadyArchived::withSku($product->sku);
            }

            $productBefore = $product->toSummary();
            $changedValues = array_intersect_key($productData, array_flip(self::EDITABLE_FIELDS));

            if (array_key_exists('sku', $changedValues)) {
                $changedValues['sku'] = trim((string) $changedValues['sku']);
                $this->productReferenceGuard->ensureSkuIsFree($changedValues['sku'], $product->id);
            }

            if (array_key_exists('unit_id', $changedValues)) {
                $this->productReferenceGuard->ensureUnitExists((string) $changedValues['unit_id']);
            }

            if (array_key_exists('tax_rate_id', $changedValues)) {
                $this->productReferenceGuard->ensureTaxRateExists((string) $changedValues['tax_rate_id']);
            }

            if (array_key_exists('category_id', $changedValues)) {
                $this->productReferenceGuard->ensureCategoryExists($changedValues['category_id'] === null ? null : (string) $changedValues['category_id']);
            }

            if (array_key_exists('parent_product_id', $changedValues)) {
                $this->productReferenceGuard->ensureParentCanHaveVariants(
                    $changedValues['parent_product_id'] === null ? null : (string) $changedValues['parent_product_id'],
                    $product->id,
                );
            }

            if (array_key_exists('currency', $changedValues)) {
                $changedValues['currency'] = strtoupper((string) $changedValues['currency']);
            }

            $product->fill($changedValues)->save();
            $product->refresh();
            $productAfter = $product->toSummary();

            $productUpdatedEvent = $this->catalogEventFactory->productUpdated($productBefore, $productAfter, $actorId);
            if ($productUpdatedEvent !== null) {
                $this->eventPublisher->publish($productUpdatedEvent);
            }

            $productPriceChangedEvent = $this->catalogEventFactory->productPriceChanged($productBefore, $productAfter, $actorId);
            if ($productPriceChangedEvent !== null) {
                $this->eventPublisher->publish($productPriceChangedEvent);
            }

            if ($productUpdatedEvent !== null) {
                $this->auditTrail->record('catalog.product.updated', 'catalog_products', $product->id, [
                    'changes' => $productUpdatedEvent->payload()['field_changes'],
                ]);
            }

            return $product;
        });
    }
}
