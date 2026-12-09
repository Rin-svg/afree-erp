<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Events;

use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Events\ProductUpdated;

/**
 * Construit les événements du catalogue à partir des produits avant et après une opération.
 * Les cas d'usage les publient ensuite avec EventPublisher, dans leur transaction.
 */
final class CatalogEventFactory
{
    public function productCreated(ProductSummary $createdProduct, ?string $actorId): ProductCreated
    {
        return new ProductCreated(
            productId: $createdProduct->id,
            sku: $createdProduct->sku,
            name: $createdProduct->name,
            type: $createdProduct->type,
            unitId: $createdProduct->unitId,
            taxRateId: $createdProduct->taxRateId,
            salePrice: $createdProduct->salePrice,
            currency: $createdProduct->currency,
            actorId: $actorId,
        );
    }

    /** Renvoie null si aucun champ n'a changé : dans ce cas on ne publie rien. */
    public function productUpdated(ProductSummary $productBefore, ProductSummary $productAfter, ?string $actorId): ?ProductUpdated
    {
        $fieldChanges = self::listFieldChanges($productBefore, $productAfter);
        if ($fieldChanges === []) {
            return null;
        }

        return new ProductUpdated(
            productId: $productAfter->id,
            sku: $productAfter->sku,
            fieldChanges: $fieldChanges,
            actorId: $actorId,
        );
    }

    /** Renvoie null si le prix de vente n'a pas changé. */
    public function productPriceChanged(ProductSummary $productBefore, ProductSummary $productAfter, ?string $actorId): ?ProductPriceChanged
    {
        if ($productBefore->salePrice === $productAfter->salePrice && $productBefore->currency === $productAfter->currency) {
            return null;
        }

        return new ProductPriceChanged(
            productId: $productAfter->id,
            sku: $productAfter->sku,
            oldSalePrice: $productBefore->salePrice,
            newSalePrice: $productAfter->salePrice,
            currency: $productAfter->currency,
            actorId: $actorId,
        );
    }

    public function productArchived(ProductSummary $archivedProduct, ?string $actorId): ProductArchived
    {
        return new ProductArchived(
            productId: $archivedProduct->id,
            sku: $archivedProduct->sku,
            type: $archivedProduct->type,
            actorId: $actorId,
        );
    }

    /** @return list<FieldChange> */
    private static function listFieldChanges(ProductSummary $productBefore, ProductSummary $productAfter): array
    {
        $comparedFields = [
            'name' => [$productBefore->name, $productAfter->name],
            'type' => [$productBefore->type, $productAfter->type],
            'status' => [$productBefore->status, $productAfter->status],
            'category_id' => [$productBefore->categoryId, $productAfter->categoryId],
            'unit_id' => [$productBefore->unitId, $productAfter->unitId],
            'tax_rate_id' => [$productBefore->taxRateId, $productAfter->taxRateId],
            'sale_price' => [$productBefore->salePrice, $productAfter->salePrice],
            'cost_price' => [$productBefore->costPrice, $productAfter->costPrice],
            'currency' => [$productBefore->currency, $productAfter->currency],
        ];

        $fieldChanges = [];
        foreach ($comparedFields as $fieldName => [$oldValue, $newValue]) {
            if ($oldValue !== $newValue) {
                $fieldChanges[] = new FieldChange($fieldName, $oldValue, $newValue);
            }
        }

        return $fieldChanges;
    }
}
