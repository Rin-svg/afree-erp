<?php

declare(strict_types=1);

namespace Afree\Billing\Application;

use Afree\Billing\Infrastructure\BillingReceipt;
use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Afree\Inventory\Contracts\Services\WarehouseDirectory;
use Illuminate\Contracts\Container\Container;

/**
 * Writes the received quantities into the stock through the public contracts
 * of afree_inventory. The inventory module is optional: when it is absent or
 * when the organization has no default warehouse, the receipt is still saved
 * and no stock movement is written. Only storable products enter the stock:
 * services and consumables are ignored.
 */
final class BillingStock
{
    public const string SOURCE_TYPE = 'billing_receipt';

    public function __construct(
        private readonly ProductCatalog $catalog,
        private readonly Container $container,
    ) {}

    /**
     * @param  list<array{product_id: string, quantity: string}>  $lines
     */
    public function receive(BillingReceipt $receipt, array $lines, ?string $actorId = null): void
    {
        if (! $this->container->bound(StockReceiver::class) || ! $this->container->bound(WarehouseDirectory::class)) {
            return;
        }

        /** @var WarehouseDirectory $warehouses */
        $warehouses = $this->container->make(WarehouseDirectory::class);
        $warehouseId = $warehouses->defaultWarehouseId();

        if ($warehouseId === null) {
            return;
        }

        /** @var StockReceiver $stock */
        $stock = $this->container->make(StockReceiver::class);

        foreach ($lines as $line) {
            if (! $this->catalog->isStorable($line['product_id'])) {
                continue;
            }

            $stock->receive(
                new StockLine($line['product_id'], $warehouseId, $line['quantity']),
                self::SOURCE_TYPE,
                $receipt->id,
                $actorId,
            );
        }
    }
}
