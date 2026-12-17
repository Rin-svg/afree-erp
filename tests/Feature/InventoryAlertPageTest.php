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
 * Écran « Alertes de stock » : produits sous leur minimum, seuils fixés,
 * modifiés et supprimés par formulaire, erreurs lisibles et isolation.
 */
final class InventoryAlertPageTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/inventory/alerts';

    private const string RICE = '01a27daa-0ea3-70a7-9f6a-9257d683c5fc';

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
        $this->actingAs($user)
            ->post(self::URL.'/thresholds', ['warehouse_id' => (string) Str::uuid(), 'product_id' => self::RICE, 'minimum_quantity' => '10'])
            ->assertForbidden();
    }

    public function test_an_empty_page_shows_no_alert_and_the_menu_entry(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun produit en alerte')
            ->assertSee('Aucun seuil pour le moment')
            ->assertSee('Fixer un seuil')
            ->assertSee('css/inventory-alerts.css')
            ->assertSee('js/inventory-alerts.js');

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Alertes de stock')
            ->assertSee('href="/inventory/alerts"', escape: false);
    }

    public function test_a_threshold_above_the_stock_raises_one_alert(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '5.000');

        $this->actingAs($manager)
            ->post(self::URL.'/thresholds', ['warehouse_id' => $warehouse, 'product_id' => self::RICE, 'minimum_quantity' => '10'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Seuil enregistré : minimum 10.000. Ce produit est déjà sous son minimum : une alerte a été envoyée.');

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'inventory.stock_level_low')->count());

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Produits sous leur minimum')
            ->assertSeeInOrder(['01a27daa', 'DLA-01', '5.000', '10.000', '5.000'])
            ->assertSee('Sous le seuil')
            ->assertDontSee('Aucun produit en alerte');
    }

    public function test_a_threshold_under_the_stock_is_only_watched(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '50.000');

        $this->actingAs($manager)
            ->post(self::URL.'/thresholds', ['warehouse_id' => $warehouse, 'product_id' => self::RICE, 'minimum_quantity' => '12,5'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Seuil enregistré : minimum 12.500.');

        $this->assertSame(0, DB::table('base_outbox')->where('event_name', 'inventory.stock_level_low')->count());

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun produit en alerte')
            ->assertSee('Suffisant')
            ->assertSee('12.500');
    }

    public function test_a_threshold_is_edited_from_the_form(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '50.000');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');
        $id = (string) DB::table('inventory_stock_thresholds')->value('id');

        $this->actingAs($manager)
            ->get(self::URL.'?edit='.$id)
            ->assertOk()
            ->assertSee('Modifier le seuil')
            ->assertSee('value="'.self::RICE.'"', false)
            ->assertSee('value="10.000"', false);

        $this->actingAs($manager)
            ->post(self::URL.'/thresholds', ['warehouse_id' => $warehouse, 'product_id' => self::RICE, 'minimum_quantity' => '20'])
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Seuil modifié : minimum 20.000.');

        $this->assertSame(1, DB::table('inventory_stock_thresholds')->count());
    }

    public function test_invalid_values_are_refused_with_readable_messages(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $this->createWarehouse($manager, 'DLA-01');

        $this->actingAs($manager)
            ->from(self::URL)
            ->post(self::URL.'/thresholds', ['warehouse_id' => 'pas-un-uuid', 'product_id' => '<script>', 'minimum_quantity' => '-5'])
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors(['warehouse_id', 'product_id', 'minimum_quantity']);

        $this->actingAs($manager)
            ->from(self::URL)
            ->post(self::URL.'/thresholds', ['warehouse_id' => (string) Str::uuid(), 'product_id' => self::RICE, 'minimum_quantity' => '10'])
            ->assertRedirect(self::URL)
            ->assertSessionHasErrors(['warehouse_id' => "Cet entrepôt n'existe pas."]);

        $this->assertSame(0, DB::table('inventory_stock_thresholds')->count());
    }

    public function test_a_threshold_is_deleted(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');
        $id = (string) DB::table('inventory_stock_thresholds')->value('id');

        $this->actingAs($manager)
            ->post(self::URL.'/thresholds/'.$id.'/delete')
            ->assertRedirect(self::URL)
            ->assertSessionHas('status', 'Seuil supprimé : ce produit ne sera plus surveillé.');

        $this->assertSame(0, DB::table('inventory_stock_thresholds')->count());
    }

    public function test_a_reader_sees_the_alerts_but_cannot_change_thresholds(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');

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
            ->assertSee('Sous le seuil')
            ->assertSee('Lecture seule')
            ->assertDontSee('Fixer un seuil');
    }

    public function test_another_organization_cannot_see_or_delete_the_threshold(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->setThreshold($manager, $warehouse, self::RICE, '10');
        $id = (string) DB::table('inventory_stock_thresholds')->value('id');

        $other = $this->createManager('autre@example.com');

        $this->actingAs($other)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun seuil pour le moment')
            ->assertDontSee('01a27daa');

        $this->actingAs($other)
            ->post(self::URL.'/thresholds/'.$id.'/delete')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Seuil introuvable dans votre organisation.');

        $this->assertSame(1, DB::table('inventory_stock_thresholds')->count());
    }

    public function test_thresholds_are_filtered_by_warehouse(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $douala = $this->createWarehouse($manager, 'DLA-01');
        $yaounde = $this->createWarehouse($manager, 'YDE-01');
        $this->setThreshold($manager, $douala, self::RICE, '10');
        $this->setThreshold($manager, $yaounde, '01a27daa-1111-70a7-9f6a-000000000002', '10');

        $this->actingAs($manager)
            ->get(self::URL.'?warehouse='.$yaounde)
            ->assertOk()
            ->assertSee('1 seuil(s) affiché(s)')
            ->assertSee('YDE-01 · Entrepôt YDE-01');
    }

    private function setThreshold(User $manager, string $warehouse, string $product, string $minimum): void
    {
        $this->actingAs($manager)
            ->post(self::URL.'/thresholds', ['warehouse_id' => $warehouse, 'product_id' => $product, 'minimum_quantity' => $minimum])
            ->assertRedirect(self::URL);
    }

    private function putInStock(User $manager, string $warehouse, string $product, string $quantity): void
    {
        DB::table('inventory_stock_levels')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $manager->organization_id,
            'product_id' => $product,
            'warehouse_id' => $warehouse,
            'quantity_on_hand' => $quantity,
            'quantity_reserved' => '0.000',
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
        $this->grant($user, 'gestionnaire_stock', ['inventory.stock.read', 'inventory.warehouse.manage', 'inventory.alert.manage']);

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
