<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Inventory\InventoryServiceProvider;
use Afree\Purchase\Application\Orders\ApprovePurchaseOrder;
use Afree\Purchase\Application\Orders\CreatePurchaseOrder;
use Afree\Purchase\Application\Receipts\RecordGoodsReceipt;
use Afree\Purchase\PurchaseServiceProvider;
use Afree\Sales\Contracts\Events\DeliveryRecorded;
use Afree\Sales\SalesServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Liaisons du stock avec les autres interfaces : stock prévisionnel
 * (commandes clients + commandes fournisseurs), sortie de stock sur une
 * livraison client, entrée de stock sur une réception de commande fournisseur.
 */
final class InventoryStockFlowTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/inventory';

    private const string PRODUCT = '01900000-0000-7000-8000-000000000501';

    private const string WAREHOUSE = '01900000-0000-7000-8000-000000000502';

    private const string ORDER = '01900000-0000-7000-8000-000000000503';

    private const string LINE = '01900000-0000-7000-8000-000000000504';

    private const string DELIVERY = '01900000-0000-7000-8000-000000000505';

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['afree_inventory', 'afree_sales', 'afree_purchase'] as $module) {
            $this->artisan('afree:modules:activate', ['module' => $module])->assertSuccessful();
        }

        $this->app->register(InventoryServiceProvider::class);
        $this->app->register(SalesServiceProvider::class);
        $this->app->register(PurchaseServiceProvider::class);

        $this->acme = $this->createOrganization('Acme');
        $this->createWarehouse();
    }

    public function test_the_forecast_mixes_orders_purchases_stock_and_threshold(): void
    {
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'warehouse_id' => self::WAREHOUSE,
            'product_id' => self::PRODUCT,
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '2.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('inventory_stock_thresholds')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'warehouse_id' => self::WAREHOUSE,
            'product_id' => self::PRODUCT,
            'minimum_quantity' => '5.000',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createSalesOrder('validated', '4.000', '1.000');
        $this->createPurchaseOrder('approved', '6.000', '1.000');

        $token = $this->tokenFor('stock@acme.test', ['inventory.stock.read']);

        $this->withToken($token)->getJson(self::URL.'/forecast')
            ->assertOk()
            ->assertJsonPath('data.0.product_id', self::PRODUCT)
            ->assertJsonPath('data.0.quantity_on_hand', '10.000')
            ->assertJsonPath('data.0.quantity_reserved', '2.000')
            ->assertJsonPath('data.0.quantity_available', '8.000')
            ->assertJsonPath('data.0.quantity_ordered', '3.000')
            ->assertJsonPath('data.0.quantity_purchased', '5.000')
            ->assertJsonPath('data.0.threshold', '5.000')
            ->assertJsonPath('data.0.forecast_available', '10.000')
            ->assertJsonPath('data.0.below_threshold', false);
    }

    public function test_a_cancelled_or_delivered_order_is_not_counted_in_the_demand(): void
    {
        $this->createSalesOrder('draft', '4.000', '0.000');
        $this->createSalesOrder('delivered', '4.000', '4.000');
        $this->createPurchaseOrder('draft', '6.000', '0.000');

        $token = $this->tokenFor('stock@acme.test', ['inventory.stock.read']);

        $this->withToken($token)->getJson(self::URL.'/forecast')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_customer_delivery_takes_the_stock_out_and_consumes_the_reservation(): void
    {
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

        $this->publish(new DeliveryRecorded(
            deliveryId: self::DELIVERY,
            number: 'BL-0001',
            orderId: self::ORDER,
            orderNumber: 'SO-0001',
            lines: [['order_line_id' => self::LINE, 'product_id' => self::PRODUCT, 'quantity' => '3.000']],
        ));

        $level = DB::table('inventory_stock_levels')
            ->where('organization_id', $this->acme)
            ->where('product_id', self::PRODUCT)
            ->first();

        $this->assertNotNull($level);
        $this->assertSame(7.0, (float) $level->quantity_on_hand);
        $this->assertSame(0.0, (float) $level->quantity_reserved);

        $this->assertDatabaseHas('inventory_reservations', [
            'sales_order_id' => self::ORDER,
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => self::PRODUCT,
            'warehouse_id' => self::WAREHOUSE,
            'type' => 'out',
            'source_type' => 'sales.delivery',
            'source_id' => self::DELIVERY,
        ]);
    }

    public function test_a_purchase_receipt_puts_the_received_quantity_in_stock(): void
    {
        $context = $this->app->make(OrganizationContext::class);

        $context->runAs($this->acme, function (): void {
            /** @var CreatePurchaseOrder $create */
            $create = $this->app->make(CreatePurchaseOrder::class);
            $order = $create->handle(
                organizationId: $this->acme,
                reference: 'PO-2026-001',
                supplierId: (string) Str::uuid(),
                supplierName: 'Acme Supplies',
                currency: 'XOF',
                lines: [[
                    'product_id' => self::PRODUCT,
                    'description' => 'Article test',
                    'quantity_ordered' => 5,
                    'unit_price' => 2,
                ]],
                createdBy: (string) Str::uuid(),
            );

            /** @var ApprovePurchaseOrder $approve */
            $approve = $this->app->make(ApprovePurchaseOrder::class);
            $approvedOrder = $approve->handle($this->acme, (string) $order->id, (string) Str::uuid());
            $lineId = (string) $approvedOrder->lines->first()->id;

            /** @var RecordGoodsReceipt $receive */
            $receive = $this->app->make(RecordGoodsReceipt::class);
            $receive->handle(
                organizationId: $this->acme,
                orderId: (string) $order->id,
                reference: 'GR-2026-001',
                receivedOn: '2026-12-16',
                receivedLines: [['order_line_id' => $lineId, 'quantity_received' => '4.000']],
                warehouseId: self::WAREHOUSE,
            );
        });

        $level = DB::table('inventory_stock_levels')
            ->where('organization_id', $this->acme)
            ->where('product_id', self::PRODUCT)
            ->where('warehouse_id', self::WAREHOUSE)
            ->first();

        $this->assertNotNull($level);
        $this->assertSame(4.0, (float) $level->quantity_on_hand);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => self::PRODUCT,
            'warehouse_id' => self::WAREHOUSE,
            'type' => 'in',
            'source_type' => 'purchase.receipt',
        ]);
    }

    // ---------- Helpers ----------

    private function publish(IntegrationEvent $event): void
    {
        $this->app->make(OrganizationContext::class)->runAs(
            $this->acme,
            fn (): string => $this->app->make(EventPublisher::class)->publish($event),
        );

        $this->artisan('afree:outbox:relay')->assertSuccessful();
    }

    private function createSalesOrder(string $status, string $quantity, string $delivered): void
    {
        DB::table('afreesales_order')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'number' => 'SO-'.Str::upper(Str::random(6)),
            'customer_id' => (string) Str::uuid(),
            'customer_name' => 'Client Test',
            'status' => $status,
            'currency' => 'XOF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = (string) DB::table('afreesales_order')
            ->where('organization_id', $this->acme)
            ->orderByDesc('created_at')
            ->value('id');

        DB::table('afreesales_order_line')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'order_id' => $orderId,
            'product_id' => self::PRODUCT,
            'sku' => 'ART-001',
            'name' => 'Article test',
            'quantity' => $quantity,
            'delivered_quantity' => $delivered,
            'unit_price' => '1.00',
            'total_excl_tax' => '1.00',
            'total_tax' => '0.00',
            'total_incl_tax' => '1.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createPurchaseOrder(string $status, string $ordered, string $received): void
    {
        $orderId = (string) Str::uuid();

        DB::table('afreepurchase_orders')->insert([
            'id' => $orderId,
            'organization_id' => $this->acme,
            'reference' => 'PO-'.Str::upper(Str::random(6)),
            'supplier_id' => (string) Str::uuid(),
            'supplier_name' => 'Fournisseur Test',
            'status' => $status,
            'total_amount' => '1.00',
            'currency' => 'XOF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('afreepurchase_order_lines')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->acme,
            'order_id' => $orderId,
            'product_id' => self::PRODUCT,
            'description' => 'Article test',
            'quantity_ordered' => $ordered,
            'quantity_received' => $received,
            'unit_price' => '1.00',
            'line_total' => '1.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createOrganization(string $name): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    private function createWarehouse(): void
    {
        DB::table('inventory_warehouses')->insert([
            'id' => self::WAREHOUSE,
            'organization_id' => $this->acme,
            'code' => 'DLA-01',
            'name' => 'Dépôt Douala',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $email, array $permissions): string
    {
        $user = User::query()->create([
            'organization_id' => $this->acme,
            'name' => $email,
            'email' => $email,
            'password' => 'a-long-passphrase',
        ]);
        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($this->acme, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();

        return $user->createToken('test', $permissions)->plainTextToken;
    }
}
