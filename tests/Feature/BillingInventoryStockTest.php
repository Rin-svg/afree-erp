<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Inventory\Contracts\Services\WarehouseDirectory;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Link between afree_billing and afree_inventory: each receipt of a storable
 * product enters the stock of the default warehouse through StockReceiver.
 * Services do not enter the stock, and a missing warehouse never blocks a
 * receipt.
 */
final class BillingInventoryStockTest extends TestCase
{
    use BillingTestHelpers;
    use RefreshDatabase;

    private string $acme;

    private string $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateBilling();
        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->supplier = $this->createSupplier($this->acme);
    }

    public function test_a_receipt_enters_storable_products_into_the_default_warehouse(): void
    {
        $warehouseId = $this->createWarehouse($this->acme);
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);

        $orderId = $this->createOrderViaApi($token, $this->supplier, [
            ['product_id' => CatalogFakes::DEMO_PRODUCT_RICE_ID, 'quantity' => '10.000'],
            ['product_id' => CatalogFakes::DEMO_PRODUCT_DELIVERY_SERVICE_ID, 'quantity' => '2.000', 'unit_price' => '5.00'],
        ]);

        $this->forgetAuthentication();
        /** @var list<array<string, mixed>> $lines */
        $lines = $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")->assertOk()->json('data.lines');
        $riceLineId = '';
        $serviceLineId = '';

        foreach ($lines as $line) {
            if (($line['sku'] ?? null) === 'RIZ-25') {
                $riceLineId = (string) $line['id'];
            }

            if (($line['sku'] ?? null) === 'SRV-LIVRAISON') {
                $serviceLineId = (string) $line['id'];
            }
        }

        $this->assertNotSame('', $riceLineId);
        $this->assertNotSame('', $serviceLineId);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/submit")->assertOk();
        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/approve")->assertOk();

        $this->forgetAuthentication();
        $receiptId = (string) $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/receipts", [
            'lines' => [
                ['order_line_id' => $riceLineId, 'quantity' => '6.000'],
                ['order_line_id' => $serviceLineId, 'quantity' => '2.000'],
            ],
        ])->assertCreated()->json('data.id');

        $level = DB::table('inventory_stock_levels')
            ->where('organization_id', $this->acme)
            ->where('product_id', CatalogFakes::DEMO_PRODUCT_RICE_ID)
            ->where('warehouse_id', $warehouseId)
            ->first();

        $this->assertNotNull($level);
        $this->assertSame('6.000', number_format((float) $level->quantity_on_hand, 3, '.', ''));

        $movements = DB::table('inventory_movements')->where('organization_id', $this->acme)->get();
        $this->assertCount(1, $movements);
        $this->assertSame('in', $movements[0]->type);
        $this->assertSame(CatalogFakes::DEMO_PRODUCT_RICE_ID, $movements[0]->product_id);
        $this->assertSame($warehouseId, $movements[0]->warehouse_id);
        $this->assertSame('billing_receipt', $movements[0]->source_type);
        $this->assertSame($receiptId, $movements[0]->source_id);
    }

    public function test_the_default_warehouse_contract_reads_the_active_default_warehouse(): void
    {
        $warehouseId = $this->createWarehouse($this->acme);

        $found = $this->app->make(OrganizationContext::class)
            ->runAs($this->acme, fn (): ?string => $this->app->make(WarehouseDirectory::class)->defaultWarehouseId());

        $this->assertSame($warehouseId, $found);
    }

    public function test_a_receipt_without_default_warehouse_is_saved_without_stock_movement(): void
    {
        $token = $this->tokenFor($this->acme, self::BILLING_ALL);
        $orderId = $this->approvedOrderViaApi($token, $this->supplier);

        $this->forgetAuthentication();
        $lineId = (string) $this->withToken($token)->getJson("/api/v1/billing/billing-orders/{$orderId}")
            ->assertOk()
            ->json('data.lines.0.id');

        $this->forgetAuthentication();
        $this->withToken($token)->postJson("/api/v1/billing/billing-orders/{$orderId}/receipts", [
            'lines' => [['order_line_id' => $lineId, 'quantity' => '4.000']],
        ])->assertCreated();

        $this->assertSame(0, DB::table('inventory_movements')->count());
    }

    private function createWarehouse(string $organizationId): string
    {
        $id = (string) Str::uuid();
        DB::table('inventory_warehouses')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'code' => 'MAIN',
            'name' => 'Entrepôt principal',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
