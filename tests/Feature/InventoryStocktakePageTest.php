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
 * Écran « Inventaires » : feuille de comptage, brouillon sans effet sur le
 * stock, validation qui corrige le stock réel, annulation et isolation.
 */
final class InventoryStocktakePageTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/inventory/stocktakes';

    private const string RICE = '01a27daa-0ea3-70a7-9f6a-9257d683c5fc';

    private const string OIL = '01a27daa-1111-70a7-9f6a-000000000002';

    private const string SOAP = '01a27daa-2222-70a7-9f6a-000000000003';

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_inventory'])->assertSuccessful();
        $this->app->register(InventoryServiceProvider::class);
    }

    public function test_the_pages_require_a_permission(): void
    {
        $user = $this->createUser('sans.droit@example.com');

        $this->actingAs($user)->get(self::URL)->assertForbidden();
        $this->actingAs($user)->get(self::URL.'/create')->assertForbidden();
        $this->actingAs($user)->post(self::URL, [])->assertForbidden();
    }

    public function test_an_empty_list_offers_a_new_stocktake_and_the_menu_entry(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');

        $this->actingAs($manager)
            ->get(self::URL)
            ->assertOk()
            ->assertSee('Aucun inventaire pour le moment')
            ->assertSee('Nouvel inventaire')
            ->assertSee('css/inventory-stocktakes.css');

        $this->actingAs($manager)
            ->get('/')
            ->assertOk()
            ->assertSee('Inventaires')
            ->assertSee('href="/inventory/stocktakes"', escape: false);
    }

    public function test_the_sheet_lists_the_products_of_the_chosen_warehouse(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $douala = $this->createWarehouse($manager, 'DLA-01');
        $yaounde = $this->createWarehouse($manager, 'YDE-01');
        $this->putInStock($manager, $douala, self::RICE, '10.000');
        $this->putInStock($manager, $yaounde, self::OIL, '7.000');

        $this->actingAs($manager)
            ->get(self::URL.'/create?warehouse='.$douala)
            ->assertOk()
            ->assertSee('Feuille de comptage — DLA-01')
            ->assertSee('01a27daa')
            ->assertSee('10.000')
            ->assertDontSee('7.000');

        $this->actingAs($manager)
            ->get(self::URL.'/create?warehouse='.$yaounde)
            ->assertOk()
            ->assertSee('Feuille de comptage — YDE-01')
            ->assertSee('7.000');
    }

    public function test_a_draft_keeps_only_counted_products_and_does_not_touch_stock(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');
        $this->putInStock($manager, $warehouse, self::OIL, '5.000');

        $id = $this->countStock($manager, $warehouse, [
            ['product_id' => self::RICE, 'counted_quantity' => '8'],
            ['product_id' => self::OIL, 'counted_quantity' => ''],
        ]);

        $this->assertSame(1, DB::table('inventory_adjustment_lines')->count());
        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));

        $this->actingAs($manager)
            ->get(self::URL.'/'.$id)
            ->assertOk()
            ->assertSee('Brouillon')
            ->assertSeeInOrder(['01a27daa', '10.000', '8.000', '-2.000'])
            ->assertSee('Valider et corriger le stock')
            ->assertSee("Annuler l'inventaire", false);
    }

    public function test_validating_corrects_the_real_stock_once(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');
        $this->putInStock($manager, $warehouse, self::OIL, '5.000');

        $id = $this->countStock($manager, $warehouse, [
            ['product_id' => self::RICE, 'counted_quantity' => '8'],
            ['product_id' => self::OIL, 'counted_quantity' => '5'],
        ]);

        $this->actingAs($manager)
            ->post(self::URL.'/'.$id.'/validate')
            ->assertRedirect(self::URL.'/'.$id)
            ->assertSessionHas('status', 'Inventaire validé : 1 écart(s) enregistré(s), le stock réel est corrigé.');

        $this->assertSame('8.000', $this->onHand($warehouse, self::RICE));
        $this->assertSame('5.000', $this->onHand($warehouse, self::OIL));

        $this->actingAs($manager)
            ->get(self::URL.'/'.$id)
            ->assertOk()
            ->assertSee('Validé')
            ->assertSeeInOrder(['10.000', '8.000', '-2.000'])
            ->assertDontSee('Valider et corriger le stock');

        $this->actingAs($manager)
            ->post(self::URL.'/'.$id.'/validate')
            ->assertRedirect(self::URL.'/'.$id)
            ->assertSessionHas('error', 'Cet inventaire est déjà validé ou annulé.');

        $this->assertSame('8.000', $this->onHand($warehouse, self::RICE));
    }

    public function test_a_product_found_in_addition_enters_the_stock(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');

        $id = $this->countStock($manager, $warehouse, [
            ['product_id' => self::RICE, 'counted_quantity' => '10'],
            'extra' => ['extra' => '1', 'product_id' => self::SOAP, 'counted_quantity' => '3,5'],
        ]);

        $this->actingAs($manager)->post(self::URL.'/'.$id.'/validate')->assertRedirect(self::URL.'/'.$id);

        $this->assertSame('3.500', $this->onHand($warehouse, self::SOAP));
        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));
    }

    public function test_cancelling_leaves_the_stock_unchanged(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');

        $id = $this->countStock($manager, $warehouse, [['product_id' => self::RICE, 'counted_quantity' => '2']]);

        $this->actingAs($manager)
            ->post(self::URL.'/'.$id.'/cancel')
            ->assertRedirect(self::URL.'/'.$id)
            ->assertSessionHas('status', "Inventaire annulé : le stock n'a pas été modifié.");

        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));

        $this->actingAs($manager)
            ->get(self::URL.'?status=cancelled')
            ->assertOk()
            ->assertSee('Annulé')
            ->assertSee('1 inventaire(s) affiché(s)');
    }

    public function test_an_empty_or_invalid_count_is_refused_with_readable_messages(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');

        $this->actingAs($manager)
            ->from(self::URL.'/create')
            ->post(self::URL, ['warehouse_id' => $warehouse, 'lines' => [['product_id' => self::RICE, 'counted_quantity' => '']]])
            ->assertRedirect(self::URL.'/create')
            ->assertSessionHasErrors(['lines' => 'Saisissez la quantité comptée pour au moins un produit.']);

        $this->actingAs($manager)
            ->from(self::URL.'/create')
            ->post(self::URL, ['warehouse_id' => $warehouse, 'lines' => [
                ['product_id' => self::RICE, 'counted_quantity' => '-4'],
                'extra' => ['extra' => '1', 'product_id' => '<script>', 'counted_quantity' => '1'],
            ]])
            ->assertRedirect(self::URL.'/create')
            ->assertSessionHasErrors(['lines.0.counted_quantity', 'lines.1.product_id']);

        $this->assertSame(0, DB::table('inventory_adjustments')->count());
    }

    public function test_a_reader_sees_stocktakes_but_cannot_validate_them(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');
        $id = $this->countStock($manager, $warehouse, [['product_id' => self::RICE, 'counted_quantity' => '8']]);

        $reader = User::query()->create([
            'organization_id' => $manager->organization_id,
            'name' => 'Lecteur',
            'email' => 'lecteur@example.com',
            'password' => 'a-strong-password',
        ]);
        $this->grant($reader, 'lecteur_stock', ['inventory.stock.read']);

        $this->actingAs($reader)->get(self::URL)->assertOk()->assertDontSee('Nouvel inventaire');
        $this->actingAs($reader)
            ->get(self::URL.'/'.$id)
            ->assertOk()
            ->assertDontSee('Valider et corriger le stock');
        $this->actingAs($reader)->post(self::URL.'/'.$id.'/validate')->assertForbidden();

        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));
    }

    public function test_another_organization_cannot_open_or_validate_the_stocktake(): void
    {
        $manager = $this->createManager('gestionnaire@example.com');
        $warehouse = $this->createWarehouse($manager, 'DLA-01');
        $this->putInStock($manager, $warehouse, self::RICE, '10.000');
        $id = $this->countStock($manager, $warehouse, [['product_id' => self::RICE, 'counted_quantity' => '8']]);

        $other = $this->createManager('autre@example.com');

        $this->actingAs($other)
            ->get(self::URL.'/'.$id)
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Inventaire introuvable dans votre organisation.');

        $this->actingAs($other)
            ->post(self::URL.'/'.$id.'/validate')
            ->assertRedirect(self::URL)
            ->assertSessionHas('error', 'Inventaire introuvable dans votre organisation.');

        $this->assertSame('10.000', $this->onHand($warehouse, self::RICE));
    }

    /** @param array<int|string, array<string, string>> $lines */
    private function countStock(User $manager, string $warehouse, array $lines): string
    {
        $response = $this->actingAs($manager)->post(self::URL, [
            'warehouse_id' => $warehouse,
            'reason' => 'Inventaire de fin de mois',
            'lines' => $lines,
        ]);

        $id = (string) DB::table('inventory_adjustments')->latest()->value('id');
        $response->assertRedirect(self::URL.'/'.$id)
            ->assertSessionHas('status', "Inventaire enregistré en brouillon : le stock ne change pas tant qu'il n'est pas validé.");

        return $id;
    }

    private function onHand(string $warehouse, string $product): string
    {
        $value = DB::table('inventory_stock_levels')
            ->where('warehouse_id', $warehouse)
            ->where('product_id', $product)
            ->value('quantity_on_hand');

        return number_format((float) $value, 3, '.', '');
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
        $this->grant($user, 'gestionnaire_stock', [
            'inventory.stock.read',
            'inventory.warehouse.manage',
            'inventory.adjustment.create',
            'inventory.adjustment.validate',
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
