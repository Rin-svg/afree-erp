<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Testing;

use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use DateTimeImmutable;

/** Faux de ProductHistoryQuery et de ProductPriceHistoryQuery. */
final class InMemoryProductHistory implements ProductHistoryQuery, ProductPriceHistoryQuery
{
    /** @var list<ProductHistoryEntry> */
    private array $historyEntries = [];

    /** @var list<PriceChangeSummary> */
    private array $priceChanges = [];

    public function addHistoryEntry(ProductHistoryEntry $historyEntry): self
    {
        $this->historyEntries[] = $historyEntry;

        return $this;
    }

    public function addPriceChange(PriceChangeSummary $priceChange): self
    {
        $this->priceChanges[] = $priceChange;

        return $this;
    }

    public function historyOfProduct(string $productId, int $limit = 50): array
    {
        $entriesOfProduct = array_values(array_filter(
            $this->historyEntries,
            static fn (ProductHistoryEntry $entry): bool => $entry->productId === $productId,
        ));
        usort($entriesOfProduct, static fn (ProductHistoryEntry $first, ProductHistoryEntry $second): int => $second->occurredAt <=> $first->occurredAt);

        return array_slice($entriesOfProduct, 0, max(1, $limit));
    }

    public function priceChangesOfProduct(string $productId): array
    {
        $changesOfProduct = array_values(array_filter(
            $this->priceChanges,
            static fn (PriceChangeSummary $priceChange): bool => $priceChange->productId === $productId,
        ));
        usort($changesOfProduct, static fn (PriceChangeSummary $first, PriceChangeSummary $second): int => $first->changedAt <=> $second->changedAt);

        return $changesOfProduct;
    }

    public function salePriceAt(string $productId, DateTimeImmutable $date): ?string
    {
        $salePriceAtDate = null;
        foreach ($this->priceChangesOfProduct($productId) as $priceChange) {
            if ($priceChange->changedAt > $date) {
                break;
            }
            $salePriceAtDate = $priceChange->newSalePrice;
        }

        return $salePriceAtDate;
    }
}
