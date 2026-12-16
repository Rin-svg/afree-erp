<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Catalog\CatalogServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pricing tools of afree_catalog: price lists with quantity tiers, customer
 * price lists, scheduled promotions, product comparison and CSV import.
 */
final class CatalogPricingApiTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL_PERMISSIONS = [
        'catalog.product.read', 'catalog.product.create', 'catalog.product.update', 'catalog.product.import',
        'catalog.price.update', 'catalog.taxrate.manage', 'catalog.category.manage',
    ];

    private const string PRODUCTS_URL = '/api/v1/catalog/products';

    private const string CUSTOMER_NDIAYE_ID = '01900000-0000-7000-8000-000000000501';

    private string $acmeOrganization;

    private string $token;

    /** @var array{bagUnitId: string, standardTaxRateId: string, exemptTaxRateId: string} */
    private array $references;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
        $this->acmeOrganization = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $this->references = $this->installDefaultReferences($this->token);
    }

    public function test_the_standard_price_is_used_when_no_price_list_applies(): void
    {
        $riceId = $this->createRice($this->token, $this->references);

        $this->withToken($this->token)->getJson(self::PRODUCTS_URL.'/'.$riceId.'/price?qty=5')
            ->assertOk()
            ->assertJsonPath('data.unit_price', '30.00')
            ->assertJsonPath('data.tax_rate', '19.2500')
            ->assertJsonPath('data.source', 'product');
    }

    public function test_the_highest_quantity_tier_reached_wins(): void
    {
        $riceId = $this->createRice($this->token, $this->references);
        $wholesaleListId = $this->createPriceList('Grossistes', null);
        $this->setPrice($wholesaleListId, $riceId, '10', '28.00');
        $this->setPrice($wholesaleListId, $riceId, '100', '25.00');

        $this->assertResolvedPrice($riceId, '?qty=9', '30.00', 'product');
        $this->assertResolvedPrice($riceId, '?qty=50', '28.00', 'price_list');
        $this->assertResolvedPrice($riceId, '?qty=100', '25.00', 'price_list');
    }

    public function test_a_customer_price_list_wins_over_a_generic_one(): void
    {
        $riceId = $this->createRice($this->token, $this->references);
        $this->setPrice($this->createPriceList('Générique', null), $riceId, '1', '29.00');
        $this->setPrice($this->createPriceList('Client Ndiaye', self::CUSTOMER_NDIAYE_ID), $riceId, '1', '27.00');

        $this->assertResolvedPrice($riceId, '?qty=1&customer='.self::CUSTOMER_NDIAYE_ID, '27.00', 'price_list');
        $this->assertResolvedPrice($riceId, '?qty=1', '29.00', 'price_list');
    }

    public function test_a_promotion_applies_only_during_its_period(): void
    {
        $riceId = $this->createRice($this->token, $this->references);

        $this->withToken($this->token)->postJson('/api/v1/catalog/promotions', [
            'name' => 'Fête du riz',
            'product_id' => $riceId,
            'discount_percent' => '10',
            'starts_on' => '2026-12-20',
            'ends_on' => '2026-12-31',
        ])->assertCreated();
        $this->forgetAuthentication();

        $this->assertResolvedPrice($riceId, '?date=2026-12-19', '30.00', 'product');
        $this->assertResolvedPrice($riceId, '?date=2026-12-24', '27.00', 'promotion');
        $this->assertResolvedPrice($riceId, '?date=2027-01-01', '30.00', 'product');
    }

    public function test_a_promotion_needs_a_target_and_a_valid_period(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/catalog/promotions', [
            'name' => 'Sans cible', 'discount_percent' => '10', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-31',
        ])->assertUnprocessable();
        $this->forgetAuthentication();

        $riceId = $this->createRice($this->token, $this->references);
        $this->withToken($this->token)->postJson('/api/v1/catalog/promotions', [
            'name' => 'À l\'envers', 'product_id' => $riceId, 'discount_percent' => '10', 'starts_on' => '2026-12-31', 'ends_on' => '2026-12-20',
        ])->assertUnprocessable();
    }

    public function test_two_products_are_compared_with_price_including_tax_and_margin(): void
    {
        $riceId = $this->createRice($this->token, $this->references);
        $deliveryId = (string) $this->withToken($this->token)->postJson(self::PRODUCTS_URL, [
            'sku' => 'SRV-LIV', 'name' => 'Livraison', 'type' => 'service',
            'unit_id' => $this->references['bagUnitId'], 'tax_rate_id' => $this->references['exemptTaxRateId'], 'sale_price' => '5.00',
        ])->assertCreated()->json('data.id');
        $this->forgetAuthentication();

        $this->withToken($this->token)->getJson(self::PRODUCTS_URL.'/compare?ids[]='.$riceId.'&ids[]='.$deliveryId)
            ->assertOk()
            ->assertJsonCount(2, 'data.products')
            ->assertJsonPath('data.products.0.sale_price_including_tax', '35.78')
            ->assertJsonPath('data.products.0.margin', '8.00')
            ->assertJsonPath('data.products.1.sale_price_including_tax', '5.00');

        $this->forgetAuthentication();
        $this->withToken($this->token)->getJson(self::PRODUCTS_URL.'/compare?ids[]='.$riceId)->assertUnprocessable();
    }

    public function test_a_csv_import_creates_valid_lines_and_reports_the_others(): void
    {
        $this->createRice($this->token, $this->references);
        $csvContent = implode("\n", [
            'sku;name;type;unit;tax;sale_price;cost_price;category',
            'HUILE-1;Huile 1 L;storable;SAC;TVA1925;12.50;9;Alimentation',
            'SUC-1;Sucre 1 kg;storable;SAC;TVA1925;8;6;Alimentation',
            'RIZ-25;Riz en double;storable;SAC;TVA1925;30;22;Alimentation',
            'MAUVAIS;Prix faux;storable;SAC;TVA1925;douze;;',
            'SUC-1;Sucre en double dans le fichier;storable;SAC;TVA1925;8;6;',
        ]);

        $this->withToken($this->token)->post(self::PRODUCTS_URL.'/import', [
            'file' => UploadedFile::fake()->createWithContent('catalogue.csv', $csvContent),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.imported', 2)
            ->assertJsonPath('data.rejected', 3);

        $this->assertSame(3, DB::table('catalog_products')->where('organization_id', $this->acmeOrganization)->count());
        $this->assertSame(1, DB::table('catalog_categories')->where('name', 'Alimentation')->count());
    }

    private function assertResolvedPrice(string $productId, string $query, string $expectedUnitPrice, string $expectedSource): void
    {
        $this->withToken($this->token)->getJson(self::PRODUCTS_URL.'/'.$productId.'/price'.$query)
            ->assertOk()
            ->assertJsonPath('data.unit_price', $expectedUnitPrice)
            ->assertJsonPath('data.source', $expectedSource);
        $this->forgetAuthentication();
    }

    private function createPriceList(string $name, ?string $customerId): string
    {
        $priceListId = (string) $this->withToken($this->token)->postJson('/api/v1/catalog/price-lists', [
            'name' => $name, 'currency' => 'XAF', 'customer_id' => $customerId,
        ])->assertCreated()->json('data.id');
        $this->forgetAuthentication();

        return $priceListId;
    }

    private function setPrice(string $priceListId, string $productId, string $minimumQuantity, string $unitPrice): void
    {
        $this->withToken($this->token)->putJson('/api/v1/catalog/price-lists/'.$priceListId.'/items', [
            'product_id' => $productId, 'minimum_quantity' => $minimumQuantity, 'unit_price' => $unitPrice,
        ])->assertOk();
        $this->forgetAuthentication();
    }

    /** @return array{bagUnitId: string, standardTaxRateId: string, exemptTaxRateId: string} */
    private function installDefaultReferences(string $token): array
    {
        $this->withToken($token)->postJson('/api/v1/catalog/setup/defaults')
            ->assertOk()
            ->assertJsonPath('data.tax_rates', 2);

        $this->forgetAuthentication();
        /** @var list<array{id: string, code: string}> $units */
        $units = $this->withToken($token)->getJson('/api/v1/catalog/units')->json('data');
        $this->forgetAuthentication();
        /** @var list<array{id: string, code: string}> $taxRates */
        $taxRates = $this->withToken($token)->getJson('/api/v1/catalog/tax-rates')->json('data');
        $this->forgetAuthentication();

        return [
            'bagUnitId' => $this->idOfCode($units, 'SAC'),
            'standardTaxRateId' => $this->idOfCode($taxRates, 'TVA1925'),
            'exemptTaxRateId' => $this->idOfCode($taxRates, 'TVA0'),
        ];
    }

    /** @param list<array{id: string, code: string}> $referenceRows */
    private function idOfCode(array $referenceRows, string $code): string
    {
        foreach ($referenceRows as $referenceRow) {
            if ($referenceRow['code'] === $code) {
                return $referenceRow['id'];
            }
        }

        $this->fail("Reference {$code} not found.");
    }

    /**
     * @param  array{bagUnitId: string, standardTaxRateId: string, exemptTaxRateId: string}  $references
     * @return array<string, mixed>
     */
    private function riceData(array $references): array
    {
        return [
            'sku' => 'RIZ-25',
            'name' => 'Riz 25 kg',
            'type' => 'storable',
            'unit_id' => $references['bagUnitId'],
            'tax_rate_id' => $references['standardTaxRateId'],
            'sale_price' => '30.00',
            'cost_price' => '22.00',
        ];
    }

    /** @param array{bagUnitId: string, standardTaxRateId: string, exemptTaxRateId: string} $references */
    private function createRice(string $token, array $references): string
    {
        $riceId = (string) $this->withToken($token)->postJson(self::PRODUCTS_URL, $this->riceData($references))
            ->assertCreated()
            ->json('data.id');
        $this->forgetAuthentication();

        return $riceId;
    }

    private function createOrganization(string $name): string
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $organizationId, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $organizationId;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organizationId, array $permissions): string
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Catalogue',
            'email' => 'catalog.'.Str::lower(Str::random(8)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roleManager = $this->app->make(RoleManager::class);
            $roleManager->assign($user, $roleManager->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }
}
