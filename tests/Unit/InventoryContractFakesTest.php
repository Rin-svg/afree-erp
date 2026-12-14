<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Inventory\Contracts\Dto\StockLevelSummary;
use Afree\Inventory\Contracts\Dto\StockLine;
use Afree\Inventory\Contracts\Exceptions\InsufficientStock;
use Afree\Inventory\Contracts\Services\StockQuery;
use Afree\Inventory\Contracts\Services\StockReceiver;
use Afree\Inventory\Contracts\Testing\InMemoryStockQuery;
use Afree\Inventory\Contracts\Testing\InMemoryStockReceiver;
use Afree\Inventory\Contracts\Testing\InventoryFakes;
use DomainException;
use Tests\TestCase;

final class InventoryContractFakesTest extends TestCase
{
    public function test_stock_level_summary_subtracts_reserved_quantity_without_floats(): void
    {
        $level = new StockLevelSummary('product-1', 'warehouse-1', '40.000', '5.500');

        $this->assertSame('34.500', $level->availableQuantity());
        $this->assertTrue($level->isAvailable());
    }

    public function test_available_quantity_never_goes_below_zero(): void
    {
        $level = new StockLevelSummary('product-1', 'warehouse-1', '2.000', '5.000');

        $this->assertSame('0.000', $level->availableQuantity());
        $this->assertFalse($level->isAvailable());
    }

    public function test_stock_line_accepts_only_a_positive_quantity_with_three_decimals(): void
    {
        $this->assertTrue((new StockLine('product-1', 'warehouse-1', '2.500'))->isValid());
        $this->assertTrue((new StockLine('product-1', 'warehouse-1', '2'))->isValid());
        $this->assertFalse((new StockLine('product-1', 'warehouse-1', '0.000'))->isValid());
        $this->assertFalse((new StockLine('product-1', 'warehouse-1', '-2.000'))->isValid());
        $this->assertFalse((new StockLine('product-1', 'warehouse-1', '2.1234'))->isValid());
    }

    public function test_insufficient_stock_is_an_http_409_problem(): void
    {
        $line = new StockLine('product-1', 'warehouse-1', '2.000');

        $exception = InsufficientStock::forLine($line, '1.000');

        $this->assertInstanceOf(DomainException::class, $exception);
        $this->assertSame(409, $exception->problemStatus());
        $this->assertSame('inventory-insufficient-stock', $exception->problemType());
        $this->assertStringContainsString('demandé 2.000', $exception->getMessage());
    }

    public function test_in_memory_stock_query_totals_the_active_warehouses_of_a_product(): void
    {
        $query = (new InMemoryStockQuery)
            ->setLevel(new StockLevelSummary('product-1', 'warehouse-a', '10.250', '0.000'))
            ->setLevel(new StockLevelSummary('product-1', 'warehouse-b', '0.750', '0.250'))
            ->setLevel(new StockLevelSummary('product-2', 'warehouse-a', '8.000', '0.000'));

        $this->assertCount(2, $query->levelsOf('product-1'));
        $this->assertSame('0.500', $query->levelOf('product-1', 'warehouse-b')?->availableQuantity());
        $this->assertSame('10.750', $query->availableQuantity('product-1'));
        $this->assertSame('0.000', $query->availableQuantity('product-3'));
    }

    public function test_in_memory_stock_receiver_tracks_products_and_records_lines(): void
    {
        $receiver = new InMemoryStockReceiver;
        $receiver->startTracking('product-1');

        $this->assertTrue($receiver->isTracking('product-1'));

        $receiver->receive(new StockLine('product-1', 'warehouse-1', '2.000'), 'purchase_receipt', 'receipt-1');
        $receiver->stopTracking('product-1', 'catalog.product_archived');

        $this->assertFalse($receiver->isTracking('product-1'));
        $this->assertCount(1, $receiver->receivedLines());
        $this->assertSame(
            [['productId' => 'product-1', 'reason' => 'catalog.product_archived']],
            $receiver->stoppedProducts(),
        );
    }

    public function test_in_memory_stock_receiver_can_simulate_insufficient_stock_once(): void
    {
        $receiver = new InMemoryStockReceiver;
        $line = new StockLine('product-1', 'warehouse-1', '2.000');
        $receiver->failNextIssueWith(InsufficientStock::forLine($line, '0.000'));

        try {
            $receiver->issue($line, 'sales_order', 'order-1');
            $this->fail('issue() should throw InsufficientStock.');
        } catch (InsufficientStock) {
            $this->assertCount(0, $receiver->issuedLines());
        }

        $receiver->issue($line, 'sales_order', 'order-1');

        $this->assertCount(1, $receiver->issuedLines());
    }

    public function test_inventory_fakes_bind_the_demo_data_in_the_container(): void
    {
        $fakes = InventoryFakes::withDemoData();
        $fakes->registerInContainer($this->app);

        $query = $this->app->make(StockQuery::class);
        $this->assertSame($fakes->stockQuery, $query);
        $this->assertSame($fakes->stockReceiver, $this->app->make(StockReceiver::class));

        $this->assertSame('35.000', $query->availableQuantity(InventoryFakes::DEMO_PRODUCT_RICE_ID));
        $this->assertTrue($fakes->stockReceiver->isTracking(InventoryFakes::DEMO_PRODUCT_RICE_ID));
        $this->assertNull($query->levelOf(InventoryFakes::DEMO_PRODUCT_NOT_STOCKED_ID, InventoryFakes::DEMO_WAREHOUSE_DEFAULT_ID));
    }
}
