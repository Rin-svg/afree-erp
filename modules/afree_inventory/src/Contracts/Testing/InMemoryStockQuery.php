<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Testing;

use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Services\StockQuery;

/** Faux de StockQuery, à utiliser dans les tests des autres modules. */
final class InMemoryStockQuery implements StockQuery
{
    /** @var array<string, StockLevelSummary> clé : productId|warehouseId */
    private array $levels = [];

    public function setLevel(StockLevelSummary $stockLevel): self
    {
        $this->levels[$this->key($stockLevel->productId, $stockLevel->warehouseId)] = $stockLevel;

        return $this;
    }

    public function levelOf(string $productId, string $warehouseId): ?StockLevelSummary
    {
        return $this->levels[$this->key($productId, $warehouseId)] ?? null;
    }

    public function levelsOf(string $productId): array
    {
        $levelsOfProduct = array_values(array_filter(
            $this->levels,
            static fn (StockLevelSummary $stockLevel): bool => $stockLevel->productId === $productId,
        ));

        return $levelsOfProduct;
    }

    public function availableQuantity(string $productId): string
    {
        $totalThousandths = 0;
        foreach ($this->levelsOf($productId) as $stockLevel) {
            $totalThousandths += (int) str_replace('.', '', $stockLevel->availableQuantity());
        }

        return intdiv($totalThousandths, 1000).'.'.str_pad((string) ($totalThousandths % 1000), 3, '0', STR_PAD_LEFT);
    }

    private function key(string $productId, string $warehouseId): string
    {
        return $productId.'|'.$warehouseId;
    }
}
