<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Products;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Catalog\Application\Events\CatalogEventFactory;
use Afree\Catalog\Contracts\Exceptions\ProductNotFound;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Infrastructure\Product;
use Illuminate\Database\ConnectionInterface;

/**
 * Archives a product: it stays visible in history but can no longer be sold.
 * Archiving twice changes nothing and publishes nothing the second time.
 */
final class ArchiveProduct
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $eventPublisher,
        private readonly AuditTrail $auditTrail,
        private readonly CatalogEventFactory $catalogEventFactory,
    ) {}

    public function __invoke(string $productId, ?string $actorId = null): Product
    {
        return $this->database->transaction(function () use ($productId, $actorId): Product {
            $product = Product::query()->lockForUpdate()->find($productId);

            if (! $product instanceof Product) {
                throw ProductNotFound::withId($productId);
            }

            if ($product->status === ProductStatus::Archived->value) {
                return $product;
            }

            $product->status = ProductStatus::Archived->value;
            $product->save();

            $this->eventPublisher->publish($this->catalogEventFactory->productArchived($product->toSummary(), $actorId));
            $this->auditTrail->record('catalog.product.archived', 'catalog_products', $product->id);

            return $product;
        });
    }
}
