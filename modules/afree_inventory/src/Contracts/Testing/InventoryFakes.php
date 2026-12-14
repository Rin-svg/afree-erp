<?php

declare(strict_types=1);

namespace Afree\Inventory\Contracts\Testing;

use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Services\StockQuery;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Illuminate\Contracts\Container\Container;

/**
 * Point d'entrée unique des faux du module stock pour les autres groupes.
 *
 * Exemple dans un test de afree_sales :
 *     $inventoryFakes = InventoryFakes::withDemoData();
 *     $inventoryFakes->registerInContainer($this->app);
 */
final class InventoryFakes
{
    public const DEMO_WAREHOUSE_DEFAULT_ID = '01900000-0000-7000-8000-000000000401';

    public const DEMO_PRODUCT_RICE_ID = '01900000-0000-7000-8000-000000000402';

    public const DEMO_PRODUCT_NOT_STOCKED_ID = '01900000-0000-7000-8000-000000000403';

    public readonly InMemoryStockQuery $stockQuery;

    public readonly InMemoryStockReceiver $stockReceiver;

    public function __construct()
    {
        $this->stockQuery = new InMemoryStockQuery;
        $this->stockReceiver = new InMemoryStockReceiver;
    }

    /** Riz 25 kg (RIZ-25) : 40.000 en stock, dont 5.000 réservés, dans l'entrepôt par défaut. */
    public static function withDemoData(): self
    {
        $inventoryFakes = new self;

        $inventoryFakes->stockQuery->setLevel(new StockLevelSummary(
            productId: self::DEMO_PRODUCT_RICE_ID,
            warehouseId: self::DEMO_WAREHOUSE_DEFAULT_ID,
            quantityOnHand: '40.000',
            quantityReserved: '5.000',
        ));

        $inventoryFakes->stockReceiver->startTracking(self::DEMO_PRODUCT_RICE_ID);

        return $inventoryFakes;
    }

    public function registerInContainer(Container $container): void
    {
        $container->instance(StockQuery::class, $this->stockQuery);
        $container->instance(StockReceiver::class, $this->stockReceiver);
    }
}
