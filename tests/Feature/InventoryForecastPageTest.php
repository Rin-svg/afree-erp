<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Inventory\InventoryServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Écran « Stock prévisionnel » : calcul en stock − réservé + à recevoir,
 * comparaison au seuil, réceptions attendues réceptionnées ou annulées.
 */
final class InventoryForecastPageTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/inventory/forecast';

    private const string RICE = '01a27daa-0ea3-70a7-9f6a-9257d683c5fc';

    private const string OIL = '02b27daa-1111-70a7-9f6a-000000000002';

    private const string SOAP = '03c27daa-2222-70a7-9f6a-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
    }

    public function test_the_page_requires_a_permission(): void
    {
        $user = $this->createUser('sans.droit@example.com');

        $this->actingAs($user)->get(self::URL)->assertForbidden();
        $this->actingAs($user)->post(self::URL.'/receipts', [])->assertForbidden();
    }

    public function test_an_empty_page_and_the_menu_entry(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun produit à prévoir')
            ->assertSee('Aucune réception attendue')
            ->assertSee('Prévoir une réception')
            ->assertSee('css/inventory-forecast.css');

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Stock prévisionnel')
            ->assertSee('href="/inventory/forecast"', escape: false);
    }

    public function test_the_forecast_adds_incoming_goods_and_compares_with_the_minimum(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');

        // Riz : 10 en stock, 4 réservés, 3 attendus → 9, sous le minimum de 10.
        $this->putInStock($manager, $warehouse, self::RICE, '10.000', '4.000');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');
        $this->expect($manager, $warehouse, self::RICE, '3');

        // Huile : rien en stock, minimum 5 → rupture prévue.
        $this->setThreshold($manager, $warehouse, self::OIL, '5');

        // Savon : 50 en stock, minimum 10 → suffisant.
        $this->putInStock($manager, $warehouse, self::SOAP, '50.000', '0.000');
        $this->setThreshold($manager, $warehouse, self::SOAP, '10');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSeeInOrder([
                '02b27daa', '0.000', '0.000', '0.000', '0.000', '0.000', '5.000', 'Rupture prévue', 'À commander : 5.000',
                '01a27daa', '10.000', '4.000', '6.000', '3.000', '9.000', '10.000', 'Sous le seuil', 'À commander : 1.000',
                '03c27daa', '50.000', '0.000', '50.000', '0.000', '50.000', '10.000', 'Suffisant',
            ]);
    }

    public function test_an_expected_receipt_does_not_change_the_real_stock(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000', '0.000');

        $this->actingAs($manager)
            ->post(self::URL.'/receipts', [
                'warehouse_id' => $warehouse,
                'product_id' => self::RICE,
                'quantity' => '12,5',
                'reference' => 'BC-2026-0001',
                'expected_on' => '2026-12-20',
            ])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', "Réception attendue enregistrée : 12.500 à recevoir. Le stock réel ne change qu'à la réception.");

        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('BC-2026-0001')
            ->assertSee('20/12/2026')
            ->assertSee('22.500');
    }

    public function test_receiving_puts_the_goods_in_stock_once(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '5.000', '0.000');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');
        $receipt = $this->expect($manager, $warehouse, self::RICE, '20');

        $this->assertTrue((bool) DB::table('inventory_stock_thresholds')->value('is_below'));

        $this->actingAs($manager)
            ->post(self::URL.'/receipts/'.$receipt.'/receive')
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Marchandise réceptionnée : 20.000 entrée(s) en stock.');

        $this->assertSame('25.000', $this->onHand($warehouse, self::RICE));
        $this->assertDatabaseHas('inventory_expected_receipts', ['id' => $receipt, 'status' => 'received']);
        $this->assertDatabaseHas('inventory_movements', ['source_type' => 'inventory.expected_receipt', 'source_id' => $receipt]);
        // L'entrée a réarmé l'alerte : le stock est revenu au-dessus du minimum.
        $this->assertFalse((bool) DB::table('inventory_stock_thresholds')->value('is_below'));

        $this->actingAs($manager)
            ->post(self::URL.'/receipts/'.$receipt.'/receive')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Cette réception est déjà reçue ou annulée.');

        $this->assertSame('25.000', $this->onHand($warehouse, self::RICE));

        $this->actingAs($manager)->get(self::URL)->assertOk()->assertSee('Dernières réceptions traitées (1)');
    }

    public function test_a_cancelled_receipt_leaves_the_forecast(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $receipt = $this->expect($manager, $warehouse, self::RICE, '7');

        $this->actingAs($manager)
            ->post(self::URL.'/receipts/'.$receipt.'/cancel')
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Réception attendue annulée : elle ne compte plus dans le prévisionnel.');

        $this->assertDatabaseHas('inventory_expected_receipts', ['id' => $receipt, 'status' => 'cancelled']);
        $this->assertSame(0, DB::table('inventory_movements')->count());

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucune réception attendue')
            ->assertSee('Aucun produit à prévoir');
    }

    public function test_invalid_receipts_are_refused_with_readable_messages(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->from(self::URL)
            ->post(self::URL.'/receipts', ['warehouse_id' => 'x', 'product_id' => '<script>', 'quantity' => '-3', 'expected_on' => 'demain'])
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors(['warehouse_id', 'product_id', 'quantity', 'expected_on']);

        $this->actingAs($manager)
            ->from(self::URL)
            ->post(self::URL.'/receipts', ['warehouse_id' => $warehouse, 'product_id' => self::RICE, 'quantity' => '0'])
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors(['quantity' => 'La quantité attendue doit être supérieure à zéro.']);

        $this->actingAs($manager)
            ->from(self::URL)
            ->post(self::URL.'/receipts', ['warehouse_id' => (string) Str::uuid(), 'product_id' => self::RICE, 'quantity' => '3'])
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors(['warehouse_id' => "Cet entrepôt n'existe pas."]);

        $this->assertSame(0, DB::table('inventory_expected_receipts')->count());
    }

    public function test_a_reader_sees_the_forecast_but_cannot_receive(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $receipt = $this->expect($manager, $warehouse, self::RICE, '7');

        $reader = User::query()->create([
            'organization_id' => $manager->organization_id,
            'name' => 'Lecteur',
            'email' => 'lecteur@example.com',
            'password' => 'a-strong-password',
        ]);
        $this->grant($reader, 'lecteur_stock', ['inventory.stock.read']);

        $this->actingAs($reader)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('7.000')
            ->assertSee('Lecture seule')
            ->assertDontSee('Prévoir une réception');

        $this->actingAs($reader)->post(self::URL.'/receipts/'.$receipt.'/receive')->assertForbidden();
        $this->assertDatabaseHas('inventory_expected_receipts', ['id' => $receipt, 'status' => 'pending']);
    }

    public function test_another_organization_cannot_receive_the_goods(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $receipt = $this->expect($manager, $warehouse, self::RICE, '7');

        $other = $this->createManager('autre@example.com');

        $this->actingAs($other)->get(self::URL)->assertOk()->assertSee('Aucune réception attendue');
        $this->actingAs($other)
            ->post(self::URL.'/receipts/'.$receipt.'/receive')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Réception introuvable dans votre organisation.');

        $this->assertDatabaseHas('inventory_expected_receipts', ['id' => $receipt, 'status' => 'pending']);
    }

    private function expect(User $manager, string $warehouse, string $product, string $quantity): string
    {
        $this->actingAs($manager)
            ->post(self::URL.'/receipts', ['warehouse_id' => $warehouse, 'product_id' => $product, 'quantity' => $quantity])
            ->assertRedirect(self::URL);

        return (string) DB::table('inventory_expected_receipts')->latest()->value('id');
    }

    private function setThreshold(User $manager, string $warehouse, string $product, string $minimum): void
    {
        $this->actingAs($manager)
            ->post('/inventory/alerts/thresholds', ['warehouse_id' => $warehouse, 'product_id' => $product, 'minimum_quantity' => $minimum])
            ->assertRedirect('/inventory/alerts');
    }

    private function onHand(string $warehouse, string $product): string
    {
        $value = DB::table('inventory_stock_levels')
            ->where('warehouse_id', $warehouse)
            ->where('product_id', $product)
            ->value('quantity_on_hand');

        return number_format((float) $value, 3, '.', '');
    }

    private function putInStock(User $manager, string $warehouse, string $product, string $onHand, string $reserved): void
    {
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $manager->organization_id,
            'product_id' => $product,
            'warehouse_id' => $warehouse,
            'quantity_on_hand' => $onHand,
            'quantity_reserved' => $reserved,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createWarehouse(User $manager, string $code): string
    {
        $this->actingAs($manager)
            ->post('/inventory/warehouses', ['code' => $code, 'name' => 'Entrepôt '.$code])
            ->assertRedirect('/inventory/warehouses');

        return (string) DB::table('inventory_warehouses')->where('code', $code)->value('id');
    }

    private function createManager(string $email): User
    {
        $user = $this->createUser($email);
        $this->grant($user, 'gestionnaire_stock', [
            'inventory.stock.read',
            'inventory.warehouse.manage',
            'inventory.alert.manage',
            'inventory.movement.create',
        ]);

        return $user;
    }

    /** @param list<string> $permissions */
    private function grant(User $user, string $code, array $permissions): void
    {
        $roles = $this->app->make(RoleManager::class);
        $roles->assign($user, $roles->createRole($user->organization_id, $code, ucfirst(str_replace('_', ' ', $code)), $permissions));
    }

    private function createUser(string $email): User
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Organisation '.substr($organizationId, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Gestionnaire',
            'email' => $email,
            'password' => 'a-strong-password',
        ]);
    }
}
