<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\Domain\Reservations\StockLedger;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\InMemoryStockLedger;
use Tests\Fixtures\SalesOrderCancelled;
use Tests\Fixtures\SalesStockReservationRequested;
use Tests\TestCase;

/**
 * Réservations de stock (afree_inventory) : une demande de
 * sales réserve ou refuse, la confirmation passe par l'outbox, l'annulation
 * libère la quantité, et un doublon n'écrit rien de plus.
 */
final class InventoryReservationTest extends TestCase
{
    use RefreshDatabase;

    private const string PRODUCT_ID = '01900000-0000-7000-8000-000000000401';

    private const string WAREHOUSE_ID = '01900000-0000-7000-8000-000000000402';

    private const string LINE_ID = '01900000-0000-7000-8000-000000000403';

    private const string ORDER_ID = '01900000-0000-7000-8000-000000000499';

    private string $organization;

    private InMemoryStockLedger $stock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->stock = new InMemoryStockLedger;
        $this->app->instance(StockLedger::class, $this->stock);

        $this->organization = (string) Str::uuid();
    }

    public function test_a_sales_demand_reserves_the_available_quantity(): void
    {
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '10.000');

        $this->publish($this->demand('3.000'));

        $this->assertDatabaseHas('inventory_reservations', [
            'organization_id' => $this->organization,
            'product_id' => self::PRODUCT_ID,
            'status' => 'confirmed',
        ]);
        $this->assertSame('3.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
        $this->assertSame('7.000', $this->stock->available(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'inventory.stock_reserved')->count());
    }

    public function test_insufficient_stock_refuses_the_reservation(): void
    {
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '2.000');

        $this->publish($this->demand('5.000'));

        $this->assertDatabaseHas('inventory_reservations', [
            'product_id' => self::PRODUCT_ID,
            'status' => 'refused',
        ]);
        $this->assertSame('0.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'inventory.stock_reservation_refused')->count());
    }

    public function test_a_redelivered_event_reserves_only_once(): void
    {
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '10.000');

        $messageId = $this->publish($this->demand('3.000'));
        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, DB::table('inventory_reservations')->count());
        $this->assertSame('3.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
    }

    public function test_cancelling_the_order_releases_the_reservation(): void
    {
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '10.000');
        $this->publish($this->demand('3.000'));

        $this->publish(new SalesOrderCancelled(self::ORDER_ID));

        $this->assertDatabaseHas('inventory_reservations', [
            'product_id' => self::PRODUCT_ID,
            'status' => 'released',
        ]);
        $this->assertSame('0.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
        $this->assertSame('10.000', $this->stock->available(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'inventory.stock_released')->count());
    }

    public function test_the_same_sales_line_is_never_reserved_twice(): void
    {
        $this->stock->put(self::WAREHOUSE_ID, self::PRODUCT_ID, '10.000');

        $this->publish($this->demand('3.000'));
        $this->publish($this->demand('3.000'));

        $this->assertSame(1, DB::table('inventory_reservations')->count());
        $this->assertSame('3.000', $this->stock->held(self::WAREHOUSE_ID, self::PRODUCT_ID)->toDecimal());
    }

    private function demand(string $quantity): SalesStockReservationRequested
    {
        return new SalesStockReservationRequested(
            salesOrderId: self::ORDER_ID,
            lines: [[
                'sales_order_line_id' => self::LINE_ID,
                'product_id' => self::PRODUCT_ID,
                'warehouse_id' => self::WAREHOUSE_ID,
                'quantity' => $quantity,
            ]],
        );
    }

    /** Publie dans l'organisation courante, puis livre les messages de l'outbox. */
    private function publish(IntegrationEvent $event): string
    {
        $messageId = $this->app->make(OrganizationContext::class)->runAs(
            $this->organization,
            fn (): string => $this->app->make(EventPublisher::class)->publish($event),
        );

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        return $messageId;
    }
}
