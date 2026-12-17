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
 * Écran « Stock prévisionnel » : accessible avec la permission de lecture,
 * affiche le menu et le tableau, et ne tombe plus en erreur 500
 * (le contrôleur passe la variable `navigation` attendue par le gabarit).
 */
final class InventoryForecastPageTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/inventory/forecast';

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
    }

    public function test_an_empty_page_is_shown_with_the_navigation_menu(): void
    {
        $reader = $this->createReader('lecteur@example.com');

        $this->actingAs($reader)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Stock prévisionnel')
            ->assertSee('Aucun stock ni commande en cours pour votre organisation.')
            ->assertSee('Applications')
            ->assertSee('Réservations de stock');
    }

    public function test_a_product_with_stock_and_threshold_is_listed(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '5.000');
        $this->setThreshold($manager, $warehouse, self::RICE, '10.000');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('1 produit(s)')
            ->assertSeeInOrder(['01a27daa', '0.000', '0.000', '5.000', '10.000', '5.000', 'Sous le seuil'])
            ->assertDontSee('Aucun stock ni commande en cours');
    }

    private function setThreshold(User $manager, string $warehouse, string $product, string $minimum): void
    {
        DB::table('inventory_stock_thresholds')->insert([
            'id' => (string) Str::uuid(),
            'organization_id' => $manager->organization_id,
            'warehouse_id' => $warehouse,
            'product_id' => $product,
            'minimum_quantity' => $minimum,
            'is_below' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
        $this->grant($user, 'gestionnaire_stock', ['inventory.stock.read', 'inventory.warehouse.manage']);

        return $user;
    }

    private function createReader(string $email): User
    {
        $user = $this->createUser($email);
        $this->grant($user, 'lecteur_stock', ['inventory.stock.read']);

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
