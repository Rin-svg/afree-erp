<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Inventory\InventoryServiceProvider;
use Afree\Sales\Contracts\Events\DeliveryRecorded;
use Afree\Sales\SalesServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * État « Livré » : à la livraison d'une ligne de commande, la réservation
 * confirmée est consommée (la quantité sort du réservé) et passe à « Livré ».
 * Une livraison partielle ne consomme que la quantité livrée.
 */
final class InventoryReservationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private const string PRODUCT = '01900000-0000-7000-8000-000000000601';

    private const string WAREHOUSE = '01900000-0000-7000-8000-000000000602';

    private const string ORDER = '01900000-0000-7000-8000-000000000603';

    private const string LINE = '01900000-0000-7000-8000-000000000604';

    private const string DELIVERY = '01900000-0000-7000-8000-000000000605';

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
        $this->app->register(SalesServiceProvider::class);

        $this->acme = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $this->acme,
            'name' => 'Acme',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_warehouses')->insert([
            'id' => self::WAREHOUSE,
            'organization_id' => $this->acme,
            'code' => 'DLA-01',
            'name' => 'Dépôt Douala',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'warehouse_id' => self::WAREHOUSE,
            'product_id' => self::PRODUCT,
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '3.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_reservations')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'sales_order_id' => self::ORDER,
            'sales_order_line_id' => self::LINE,
            'product_id' => self::PRODUCT,
            'warehouse_id' => self::WAREHOUSE,
            'quantity' => '3.000',
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_delivering_the_whole_line_marks_the_reservation_delivered(): void
    {
        $this->deliver('3.000');

        $this->assertDatabaseHas('inventory_reservations', [
            'sales_order_id' => self::ORDER,
            'status' => 'delivered',
        ]);
        $this->assertNotNull(
            DB::table('inventory_reservations')->where('sales_order_id', self::ORDER)->value('delivered_at'),
        );
        $this->assertSame(7.0, (float) DB::table('inventory_stock_levels')
            ->where('product_id', self::PRODUCT)->value('quantity_on_hand'));
        $this->assertSame(0.0, (float) DB::table('inventory_stock_levels')
            ->where('product_id', self::PRODUCT)->value('quantity_reserved'));
        $this->assertSame(1, DB::table('inventory_movements')
            ->where('source_type', 'sales.delivery')->where('type', 'out')->count());
    }

    public function test_a_partial_delivery_keeps_the_remaining_quantity_reserved(): void
    {
        $this->deliver('1.000');

        $reservation = DB::table('inventory_reservations')->where('sales_order_id', self::ORDER)->first();
        $this->assertNotNull($reservation);
        $this->assertSame('confirmed', $reservation->status);
        $this->assertSame(2.0, (float) $reservation->quantity);
        $this->assertNull($reservation->delivered_at);
        $this->assertSame(9.0, (float) DB::table('inventory_stock_levels')
            ->where('product_id', self::PRODUCT)->value('quantity_on_hand'));
        $this->assertSame(2.0, (float) DB::table('inventory_stock_levels')
            ->where('product_id', self::PRODUCT)->value('quantity_reserved'));
    }

    private function deliver(string $quantity): void
    {
        $this->app->make(OrganizationContext::class)->runAs(
            $this->acme,
            fn (): string => $this->app->make(EventPublisher::class)->publish(new DeliveryRecorded(
                deliveryId: self::DELIVERY,
                number: 'BL-0001',
                orderId: self::ORDER,
                orderNumber: 'SO-0001',
                lines: [['order_line_id' => self::LINE, 'product_id' => self::PRODUCT, 'quantity' => $quantity]],
            )),
        );

        $this->artisan('afree:outbox:relay')->assertSuccessful();
    }
}
