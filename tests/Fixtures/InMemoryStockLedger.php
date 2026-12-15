<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Afree\Inventory\Domain\Reservations\Quantity;
use Afree\Inventory\Domain\Reservations\StockLedger;

/** Faux en mémoire : remplace les niveaux de stock dans les tests du module. */
final class InMemoryStockLedger implements StockLedger
{
    /** @var array<string, Quantity> */
    private array $available = [];

    /** @var array<string, Quantity> */
    private array $held = [];

    public function put(string $warehouseId, string $productId, string $quantity): void
    {
        $this->available[$this->key($warehouseId, $productId)] = Quantity::fromDecimal($quantity);
    }

    public function held(string $warehouseId, string $productId): Quantity
    {
        return $this->held[$this->key($warehouseId, $productId)] ?? Quantity::zero();
    }

    public function available(string $warehouseId, string $productId): Quantity
    {
        return $this->available[$this->key($warehouseId, $productId)] ?? Quantity::zero();
    }

    public function lockAvailable(string $warehouseId, string $productId): Quantity
    {
        return $this->available($warehouseId, $productId);
    }

    public function hold(string $warehouseId, string $productId, Quantity $quantity): void
    {
        $key = $this->key($warehouseId, $productId);
        $this->available[$key] = $this->available($warehouseId, $productId)->minus($quantity);
        $this->held[$key] = $this->held($warehouseId, $productId)->plus($quantity);
    }

    public function release(string $warehouseId, string $productId, Quantity $quantity): void
    {
        $key = $this->key($warehouseId, $productId);
        $this->available[$key] = $this->available($warehouseId, $productId)->plus($quantity);
        $this->held[$key] = $this->held($warehouseId, $productId)->minus($quantity);
    }

    private function key(string $warehouseId, string $productId): string
    {
        return $warehouseId.'|'.$productId;
    }
}
