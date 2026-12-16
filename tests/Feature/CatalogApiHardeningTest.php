<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Catalog\CatalogServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Hardening tests of the afree_catalog API: field validation, the permission
 * matrix, authentication, write isolation between organizations, promotions
 * and reference errors.
 */
final class CatalogApiHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL_PERMISSIONS = [
        'catalog.product.read', 'catalog.product.create', 'catalog.product.update', 'catalog.product.archive',
        'catalog.product.import', 'catalog.price.update', 'catalog.taxrate.manage', 'catalog.category.manage',
        'catalog.history.read',
    ];

    private const string BASE = '/api/v1/catalog';

    private string $acmeOrganization;

    private string $token;

    /** @var array{bagUnitId: string, standardTaxRateId: string} */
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

    public function test_the_health_endpoint_reports_the_module_as_active(): void
    {
        $this->forgetAuthentication();

        $this->getJson(self::BASE.'/health')
            ->assertOk()
            ->assertJsonPath('data.module', 'afree_catalog')
            ->assertJsonPath('data.status', 'active');
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('invalidProductPayloads')]
    public function test_an_invalid_product_is_refused_and_nothing_is_stored(array $changes, string $field): void
    {
        $this->api($this->token, 'POST', self::BASE.'/products', $this->riceData($changes))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, DB::table('catalog_products')->count());
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidProductPayloads(): iterable
    {
        yield 'missing sku' => [['sku' => null], 'sku'];
        yield 'sku too long' => [['sku' => str_repeat('A', 65)], 'sku'];
        yield 'missing name' => [['name' => null], 'name'];
        yield 'unknown type' => [['type' => 'bogus'], 'type'];
        yield 'missing unit' => [['unit_id' => null], 'unit_id'];
        yield 'unit is not a uuid' => [['unit_id' => 'abc'], 'unit_id'];
        yield 'missing tax rate' => [['tax_rate_id' => null], 'tax_rate_id'];
        yield 'missing price' => [['sale_price' => null], 'sale_price'];
        yield 'price with a comma' => [['sale_price' => '12,5'], 'sale_price'];
        yield 'negative price' => [['sale_price' => '-5'], 'sale_price'];
        yield 'three decimals' => [['sale_price' => '12.345'], 'sale_price'];
        yield 'cost price is text' => [['cost_price' => 'abc'], 'cost_price'];
        yield 'currency too short' => [['currency' => 'XA'], 'currency'];
        yield 'currency with a digit' => [['currency' => 'X1Z'], 'currency'];
    }

    public function test_an_invalid_update_is_refused(): void
    {
        $riceId = $this->createProduct($this->token, $this->riceData());

        $this->api($this->token, 'PATCH', self::BASE.'/products/'.$riceId, ['sale_price' => '12,5'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sale_price');

        $this->api($this->token, 'PATCH', self::BASE.'/products/'.$riceId, ['sku' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');

        $this->api($this->token, 'GET', self::BASE.'/products/'.$riceId)
            ->assertOk()
            ->assertJsonPath('data.sale_price', '30.00');
    }

    public function test_unknown_references_are_refused_on_the_right_field(): void
    {
        $this->api($this->token, 'POST', self::BASE.'/products', $this->riceData(['unit_id' => (string) Str::uuid()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit_id');

        $this->api($this->token, 'POST', self::BASE.'/products', $this->riceData(['tax_rate_id' => (string) Str::uuid()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tax_rate_id');

        $this->api($this->token, 'POST', self::BASE.'/products', $this->riceData(['parent_product_id' => (string) Str::uuid()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_product_id');

        $this->assertSame(0, DB::table('catalog_products')->count());
    }

    public function test_a_variant_cannot_have_variants_of_its_own(): void
    {
        $riceId = $this->createProduct($this->token, $this->riceData());
        $variantId = $this->createProduct($this->token, $this->riceData(['sku' => 'RIZ-25-B', 'parent_product_id' => $riceId]));

        $this->api($this->token, 'POST', self::BASE.'/products', $this->riceData(['sku' => 'RIZ-25-C', 'parent_product_id' => $variantId]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_product_id');
    }

    public function test_the_list_is_paginated_and_its_filters_are_validated(): void
    {
        $this->createProduct($this->token, $this->riceData());
        $this->createProduct($this->token, $this->riceData(['sku' => 'SUC-1', 'name' => 'Sucre 1 kg']));

        $this->api($this->token, 'GET', self::BASE.'/products?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);

        $this->api($this->token, 'GET', self::BASE.'/products?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->api($this->token, 'GET', self::BASE.'/products?status=bogus')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    #[DataProvider('writeEndpoints')]
    public function test_a_read_only_user_is_refused_on_every_write_endpoint(string $method, string $path): void
    {
        $readerToken = $this->tokenFor($this->acmeOrganization, ['catalog.product.read']);

        $this->api($readerToken, $method, self::BASE.str_replace('{id}', (string) Str::uuid(), $path))
            ->assertForbidden();
    }

    #[DataProvider('writeEndpoints')]
    public function test_an_anonymous_request_is_refused_on_every_write_endpoint(string $method, string $path): void
    {
        $this->forgetAuthentication();

        $this->flushHeaders()
            ->json($method, self::BASE.str_replace('{id}', (string) Str::uuid(), $path))
            ->assertUnauthorized();
    }

    #[DataProvider('readEndpoints')]
    public function test_a_read_only_user_can_use_the_read_endpoints(string $path): void
    {
        $readerToken = $this->tokenFor($this->acmeOrganization, ['catalog.product.read']);

        $this->api($readerToken, 'GET', self::BASE.$path)->assertOk();
    }

    #[DataProvider('readEndpoints')]
    public function test_a_user_without_any_permission_is_refused_on_the_read_endpoints(string $path): void
    {
        $nobodyToken = $this->tokenFor($this->acmeOrganization, []);

        $this->api($nobodyToken, 'GET', self::BASE.$path)->assertForbidden();
    }

    /** @return iterable<string, array{string, string}> */
    public static function writeEndpoints(): iterable
    {
        yield 'create product' => ['POST', '/products'];
        yield 'update product' => ['PATCH', '/products/{id}'];
        yield 'archive product' => ['POST', '/products/{id}/archive'];
        yield 'import products' => ['POST', '/products/import'];
        yield 'product history' => ['GET', '/products/{id}/history'];
        yield 'create category' => ['POST', '/categories'];
        yield 'update category' => ['PATCH', '/categories/{id}'];
        yield 'create unit' => ['POST', '/units'];
        yield 'create tax rate' => ['POST', '/tax-rates'];
        yield 'install defaults' => ['POST', '/setup/defaults'];
        yield 'create price list' => ['POST', '/price-lists'];
        yield 'set price list item' => ['PUT', '/price-lists/{id}/items'];
        yield 'create promotion' => ['POST', '/promotions'];
        yield 'stop promotion' => ['POST', '/promotions/{id}/stop'];
    }

    /** @return iterable<string, array{string}> */
    public static function readEndpoints(): iterable
    {
        yield 'products' => ['/products'];
        yield 'categories' => ['/categories'];
        yield 'units' => ['/units'];
        yield 'tax rates' => ['/tax-rates'];
        yield 'price lists' => ['/price-lists'];
        yield 'promotions' => ['/promotions'];
    }

    public function test_another_organization_cannot_modify_or_archive_a_product(): void
    {
        $riceId = $this->createProduct($this->token, $this->riceData());
        $otherToken = $this->tokenFor($this->createOrganization('Autre'), self::ALL_PERMISSIONS);

        $this->api($otherToken, 'PATCH', self::BASE.'/products/'.$riceId, ['name' => 'Piratage'])->assertNotFound();
        $this->api($otherToken, 'POST', self::BASE.'/products/'.$riceId.'/archive')->assertNotFound();

        $this->assertSame('active', DB::table('catalog_products')->where('id', $riceId)->value('status'));
        $this->assertSame('Riz 25 kg', DB::table('catalog_products')->where('id', $riceId)->value('name'));
    }

    public function test_the_same_sku_can_exist_in_two_organizations(): void
    {
        $this->createProduct($this->token, $this->riceData());

        $otherToken = $this->tokenFor($this->createOrganization('Autre'), self::ALL_PERMISSIONS);
        $otherReferences = $this->installDefaultReferences($otherToken);

        $this->api($otherToken, 'POST', self::BASE.'/products', [
            'sku' => 'RIZ-25', 'name' => 'Riz 25 kg', 'type' => 'storable',
            'unit_id' => $otherReferences['bagUnitId'], 'tax_rate_id' => $otherReferences['standardTaxRateId'],
            'sale_price' => '30.00',
        ])->assertCreated();

        $this->assertSame(2, DB::table('catalog_products')->where('sku', 'RIZ-25')->count());
    }

    public function test_the_strongest_promotion_wins_and_a_stopped_one_no_longer_applies(): void
    {
        $riceId = $this->createProduct($this->token, $this->riceData());

        $this->createPromotion($riceId, 'Petite remise', '10');
        $strongId = $this->createPromotion($riceId, 'Grosse remise', '20');

        $this->api($this->token, 'GET', self::BASE.'/products/'.$riceId.'/price?date=2026-12-24')
            ->assertOk()
            ->assertJsonPath('data.unit_price', '24.00')
            ->assertJsonPath('data.source', 'promotion');

        $this->api($this->token, 'POST', self::BASE.'/promotions/'.$strongId.'/stop')->assertSuccessful();

        $this->api($this->token, 'GET', self::BASE.'/products/'.$riceId.'/price?date=2026-12-24')
            ->assertOk()
            ->assertJsonPath('data.unit_price', '27.00')
            ->assertJsonPath('data.source', 'promotion');
    }

    public function test_a_price_route_with_an_invalid_identifier_does_not_exist(): void
    {
        $this->api($this->token, 'GET', self::BASE.'/products/not-a-uuid/price')->assertNotFound();
    }

    private function createPromotion(string $productId, string $name, string $percent): string
    {
        return (string) $this->api($this->token, 'POST', self::BASE.'/promotions', [
            'name' => $name,
            'product_id' => $productId,
            'discount_percent' => $percent,
            'starts_on' => '2026-12-20',
            'ends_on' => '2026-12-31',
        ])->assertCreated()->json('data.id');
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function riceData(array $changes = []): array
    {
        return array_merge([
            'sku' => 'RIZ-25',
            'name' => 'Riz 25 kg',
            'type' => 'storable',
            'unit_id' => $this->references['bagUnitId'],
            'tax_rate_id' => $this->references['standardTaxRateId'],
            'sale_price' => '30.00',
            'cost_price' => '22.00',
        ], $changes);
    }

    /** @param array<string, mixed> $data */
    private function createProduct(string $token, array $data): string
    {
        return (string) $this->api($token, 'POST', self::BASE.'/products', $data)
            ->assertCreated()
            ->json('data.id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TestResponse<JsonResponse>
     */
    private function api(string $token, string $method, string $url, array $data = []): TestResponse
    {
        $this->forgetAuthentication();

        return $this->withToken($token)->json($method, $url, $data);
    }

    /** @return array{bagUnitId: string, standardTaxRateId: string} */
    private function installDefaultReferences(string $token): array
    {
        $this->api($token, 'POST', self::BASE.'/setup/defaults')->assertOk();

        /** @var list<array{id: string, code: string}> $units */
        $units = $this->api($token, 'GET', self::BASE.'/units')->json('data');
        /** @var list<array{id: string, code: string}> $taxRates */
        $taxRates = $this->api($token, 'GET', self::BASE.'/tax-rates')->json('data');

        return [
            'bagUnitId' => $this->idOfCode($units, 'SAC'),
            'standardTaxRateId' => $this->idOfCode($taxRates, 'TVA1925'),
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
            $roleManager->assign($user, $roleManager->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Role', $permissions));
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
