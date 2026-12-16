<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Inventory\Application\Alerts\AvailableStock;

/** Fake: replaces the stock levels in the stock alert tests. */
final class InMemoryAvailableStock implements AvailableStock
{
    /** @var array<string, string> */
    private array $available = [];

    public function put(string $warehouseId, string $productId, string $quantity): void
    {
        $this->available["{$warehouseId}|{$productId}"] = $quantity;
    }

    public function available(string $warehouseId, string $productId): string
    {
        return $this->available["{$warehouseId}|{$productId}"] ?? '0.000';
    }
}
