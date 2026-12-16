<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Catalog\CatalogServiceProvider;
use Afree\Catalog\Infrastructure\Product;
use Afree\Catalog\Infrastructure\TaxRate;
use Afree\Catalog\Infrastructure\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Catalogue web screens (afree_catalog): list, product form, archiving,
 * comparison, CSV import and the settings pages.
 */
final class CatalogWebInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL_PERMISSIONS = [
        'catalog.product.read', 'catalog.product.create', 'catalog.product.update', 'catalog.product.archive',
        'catalog.product.import', 'catalog.category.manage', 'catalog.price.update', 'catalog.taxrate.manage',
        'catalog.history.read',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
    }

    public function test_catalog_screens_require_permissions_and_the_menu_links_to_the_module(): void
    {
        $organizationId = $this->createOrganization();
        $userWithoutPermissions = $this->userIn($organizationId, []);
        $reader = $this->userIn($organizationId, ['catalog.product.read']);

        $this->actingAs($userWithoutPermissions)->get(route('catalog.products.index'))->assertForbidden();
        $this->actingAs($userWithoutPermissions)->get(route('dashboard'))->assertOk()->assertDontSee('/catalog', false);

        $this->actingAs($reader)->get(route('catalog.products.index'))
            ->assertOk()
            ->assertSee(__('catalog::ui.products.title'))
            ->assertSee(__('catalog::ui.products.empty'));
        $this->actingAs($reader)->get(route('dashboard'))->assertOk()->assertSee('/catalog', false);
        $this->actingAs($reader)->get(route('catalog.products.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('catalog.import'))->assertForbidden();
    }

    public function test_a_product_is_created_shown_updated_and_archived_from_the_screens(): void
    {
        $this->actingAs($this->userWith(self::ALL_PERMISSIONS));
        $this->post(route('catalog.settings.defaults'))->assertSessionHas('status', __('catalog::ui.messages.defaults_installed'));

        $bagUnit = Unit::query()->where('code', 'SAC')->firstOrFail();
        $standardTaxRate = TaxRate::query()->where('code', 'TVA1925')->firstOrFail();

        $this->get(route('catalog.products.create'))->assertOk()->assertSee(__('catalog::ui.products.create_title'));
        $this->post(route('catalog.products.store'), [
            'sku' => 'RIZ-25',
            'name' => 'Riz 25 kg',
            'type' => 'storable',
            'unit_id' => $bagUnit->id,
            'tax_rate_id' => $standardTaxRate->id,
            'sale_price' => '30,00',
            'cost_price' => '22',
            'characteristics_text' => "Origine: Cameroun\nPoids: 25 kg",
        ])->assertSessionHas('status', __('catalog::ui.messages.created'));

        $rice = Product::query()->where('sku', 'RIZ-25')->firstOrFail();
        $this->assertSame('30.00', (string) $rice->sale_price);
        $this->assertSame(['Origine' => 'Cameroun', 'Poids' => '25 kg'], $rice->characteristicList());

        $this->get(route('catalog.products.index'))->assertOk()->assertSee('RIZ-25')->assertSee('Riz 25 kg');
        $this->get(route('catalog.products.index', ['view' => 'kanban']))->assertOk()->assertSee('Riz 25 kg');
        $this->get(route('catalog.products.show', ['product' => $rice->id]))->assertOk()->assertSee('35,78');
        $this->get(route('catalog.products.edit', ['product' => $rice->id]))->assertOk();

        $this->patch(route('catalog.products.update', ['product' => $rice->id]), ['name' => 'Riz parfumé 25 kg', 'sale_price' => '32'])
            ->assertSessionHas('status', __('catalog::ui.messages.updated'));
        $this->assertSame('Riz parfumé 25 kg', $rice->refresh()->name);

        $this->post(route('catalog.products.archive', ['product' => $rice->id]))
            ->assertSessionHas('status', __('catalog::ui.messages.archived'));
        $this->assertSame('archived', $rice->refresh()->status);
    }

    public function test_the_import_compare_and_settings_pages_work(): void
    {
        $this->actingAs($this->userWith(self::ALL_PERMISSIONS));
        $this->post(route('catalog.settings.defaults'));

        $this->get(route('catalog.import'))->assertOk()->assertSee(__('catalog::ui.import.title'));
        $this->post(route('catalog.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('catalogue.csv', "sku,name,type,unit,tax,sale_price\nHUILE-1,Huile 1 L,storable,SAC,TVA1925,12.50\nSUC-1,Sucre 1 kg,storable,KG,TVA1925,8\n"),
        ])->assertRedirect();
        $this->assertSame(2, Product::query()->count());

        $productIds = Product::query()->orderBy('sku')->pluck('id')->all();
        $this->get(route('catalog.compare', ['ids' => $productIds]))->assertOk()->assertSee('HUILE-1')->assertSee('SUC-1');

        $this->get(route('catalog.categories'))->assertOk();
        $this->post(route('catalog.categories.store'), ['name' => 'Alimentation'])
            ->assertSessionHas('status', __('catalog::ui.messages.category_saved'));
        $this->get(route('catalog.pricing'))->assertOk();
        $this->get(route('catalog.settings'))->assertOk()->assertSee('TVA1925');
    }

    private function createOrganization(): string
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Organisation '.$organizationId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $organizationId;
    }

    /** @param list<string> $permissions */
    private function userWith(array $permissions): User
    {
        return $this->userIn($this->createOrganization(), $permissions);
    }

    /** @param list<string> $permissions */
    private function userIn(string $organizationId, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Test User',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roleManager = $this->app->make(RoleManager::class);
            $roleManager->assign($user, $roleManager->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        return $user;
    }
}
