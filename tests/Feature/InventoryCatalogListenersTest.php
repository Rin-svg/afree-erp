<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Catalog\CatalogServiceProvider;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Écouteurs catalogue → stock (afree_inventory, partie de Megane) :
 * produits créés et archivés passent par l'outbox, module.json déclare les
 * écouteurs, et le suivi de stock suit sans doublon.
 */
final class InventoryCatalogListenersTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTOR_ID = '01900000-0000-7000-8000-000000000901';

    private string $acme;

    private string $other;

    private string $rice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
        $this->app->register(InventoryServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->other = $this->createOrganization('Autre');
        $this->rice = (string) Str::uuid();
    }

    public function test_a_storable_product_starts_being_tracked(): void
    {
        $messageId = $this->publish($this->acme, $this->productCreated('storable'));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertDatabaseHas('inventory_stock_trackings', [
            'organization_id' => $this->acme,
            'product_id' => $this->rice,
            'stopped_at' => null,
            'stop_reason' => null,
        ]);
        $this->assertDatabaseHas('base_outbox', [
            'id' => $messageId,
            'status' => 'published',
        ]);
    }

    public function test_a_non_storable_product_is_not_tracked(): void
    {
        $this->publish($this->acme, $this->productCreated('service'));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(0, DB::table('inventory_stock_trackings')->count());
    }

    public function test_a_redelivered_created_event_starts_tracking_only_once(): void
    {
        $messageId = $this->publish($this->acme, $this->productCreated('storable'));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, DB::table('inventory_stock_trackings')
            ->where('organization_id', $this->acme)
            ->where('product_id', $this->rice)
            ->count());
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'published']);
    }

    public function test_an_archived_product_stops_being_tracked_and_keeps_its_stock(): void
    {
        $warehouse = $this->createWarehouse($this->acme, 'MAIN');
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'product_id' => $this->rice,
            'warehouse_id' => $warehouse,
            'quantity_on_hand' => '7.000',
            'quantity_reserved' => '0.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->publish($this->acme, $this->productCreated('storable'));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->publish($this->acme, new ProductArchived(
            productId: $this->rice,
            sku: 'RIZ-25',
            type: 'storable',
            actorId: self::ACTOR_ID,
        ));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $tracking = DB::table('inventory_stock_trackings')
            ->where('organization_id', $this->acme)
            ->where('product_id', $this->rice)
            ->first();
        $this->assertNotNull($tracking);
        $this->assertNotNull($tracking->stopped_at);
        $this->assertSame('catalog.product_archived', $tracking->stop_reason);

        $level = DB::table('inventory_stock_levels')
            ->where('organization_id', $this->acme)
            ->where('product_id', $this->rice)
            ->first();
        $this->assertNotNull($level);
        $this->assertSame('7.000', number_format((float) $level->quantity_on_hand, 3, '.', ''));
    }

    public function test_tracking_of_one_organization_does_not_leak_to_another(): void
    {
        $this->publish($this->acme, $this->productCreated('storable'));
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, DB::table('inventory_stock_trackings')->where('organization_id', $this->acme)->count());
        $this->assertSame(0, DB::table('inventory_stock_trackings')->where('organization_id', $this->other)->count());
    }

    // ---------- Helpers ----------

    private function productCreated(string $type): ProductCreated
    {
        return new ProductCreated(
            productId: $this->rice,
            sku: 'RIZ-25',
            name: 'Riz 25 kg',
            type: $type,
            unitId: 'unit-bag',
            taxRateId: 'tax-standard',
            salePrice: '30.00',
            currency: 'XAF',
            actorId: self::ACTOR_ID,
        );
    }

    private function publish(string $organizationId, IntegrationEvent $event): string
    {
        return $this->app->make(OrganizationContext::class)->runAs(
            $organizationId,
            fn (): string => $this->app->make(EventPublisher::class)->publish($event),
        );
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createWarehouse(string $organizationId, string $code): string
    {
        $id = (string) Str::uuid();
        DB::table('inventory_warehouses')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'code' => $code,
            'name' => $code,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
