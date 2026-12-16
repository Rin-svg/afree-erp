<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Catalog\CatalogServiceProvider;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Services\ProductQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Products API of afree_catalog: creation, update, archiving, events in the
 * outbox, permissions and isolation between organizations.
 */
final class CatalogProductApiTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL_PERMISSIONS = [
        'catalog.product.read', 'catalog.product.create', 'catalog.product.update', 'catalog.product.archive',
        'catalog.taxrate.manage', 'catalog.category.manage', 'catalog.history.read',
    ];

    private const string PRODUCTS_URL = '/api/v1/catalog/products';

    private string $acmeOrganization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
        $this->acmeOrganization = $this->createOrganization('Acme');
    }

    public function test_a_product_is_created_with_the_default_references_and_publishes_its_event(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);

        $this->withToken($token)->postJson(self::PRODUCTS_URL, [
            'sku' => 'RIZ-25',
            'name' => 'Riz 25 kg',
            'type' => 'storable',
            'unit_id' => $references['bagUnitId'],
            'tax_rate_id' => $references['standardTaxRateId'],
            'sale_price' => '30.00',
            'cost_price' => '22.00',
            'characteristics' => ['Origine' => 'Cameroun'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.sku', 'RIZ-25')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.sale_price', '30.00')
            ->assertJsonPath('data.currency', 'XAF')
            ->assertJsonPath('data.characteristics.Origine', 'Cameroun');

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'catalog.product_created')->count());
        $this->assertSame(1, DB::table('base_audit_log')->where('action', 'catalog.product.created')->count());
    }

    public function test_a_sku_already_used_in_the_organization_is_refused(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);
        $this->createRice($token, $references);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::PRODUCTS_URL, $this->riceData($references))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sku');
    }

    public function test_changing_the_price_publishes_updated_and_price_changed_events(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);
        $riceId = $this->createRice($token, $references);

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::PRODUCTS_URL.'/'.$riceId, ['sale_price' => '32.00', 'name' => 'Riz parfumé 25 kg'])
            ->assertOk()
            ->assertJsonPath('data.sale_price', '32.00')
            ->assertJsonPath('data.name', 'Riz parfumé 25 kg');

        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'catalog.product_updated')->count());
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'catalog.product_price_changed')->count());

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::PRODUCTS_URL.'/'.$riceId, ['name' => 'Riz parfumé 25 kg'])->assertOk();
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'catalog.product_updated')->count());
    }

    public function test_an_archived_product_can_no_longer_be_changed_and_is_not_sellable(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);
        $riceId = $this->createRice($token, $references);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::PRODUCTS_URL.'/'.$riceId.'/archive')
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');
        $this->assertSame(1, DB::table('base_outbox')->where('event_name', 'catalog.product_archived')->count());

        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::PRODUCTS_URL.'/'.$riceId, ['name' => 'Autre nom'])->assertStatus(409);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::PRODUCTS_URL.'/'.$riceId.'/price')->assertStatus(409);
    }

    public function test_products_are_listed_searched_and_filtered(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);
        $this->createRice($token, $references);

        $this->forgetAuthentication();
        $this->withToken($token)->postJson(self::PRODUCTS_URL, [
            'sku' => 'SRV-LIV', 'name' => 'Livraison', 'type' => 'service',
            'unit_id' => $references['bagUnitId'], 'tax_rate_id' => $references['standardTaxRateId'], 'sale_price' => '5',
        ])->assertCreated();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::PRODUCTS_URL.'?q=riz')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'RIZ-25')
            ->assertJsonPath('meta.total', 1);

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::PRODUCTS_URL.'?type=service')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'SRV-LIV');
    }

    public function test_another_organization_sees_nothing_and_the_contract_reads_the_real_data(): void
    {
        $acmeToken = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($acmeToken);
        $riceId = $this->createRice($acmeToken, $references);

        $otherToken = $this->tokenFor($this->createOrganization('Autre'), self::ALL_PERMISSIONS);
        $this->withToken($otherToken)->getJson(self::PRODUCTS_URL.'/'.$riceId)->assertNotFound();
        $this->forgetAuthentication();
        $this->withToken($otherToken)->getJson(self::PRODUCTS_URL)->assertOk()->assertJsonCount(0, 'data');

        $riceSummary = $this->app->make(OrganizationContext::class)->runAs(
            $this->acmeOrganization,
            fn (): ProductSummary => $this->app->make(ProductQuery::class)->getById($riceId),
        );
        $this->assertSame('RIZ-25', $riceSummary->sku);
        $this->assertTrue($riceSummary->isStorable());
    }

    public function test_requests_without_the_permission_are_refused(): void
    {
        $readerToken = $this->tokenFor($this->acmeOrganization, ['catalog.product.read']);

        $this->withToken($readerToken)->getJson(self::PRODUCTS_URL)->assertOk();
        $this->forgetAuthentication();
        $this->withToken($readerToken)->postJson(self::PRODUCTS_URL, ['sku' => 'X'])->assertForbidden();
        $this->forgetAuthentication();
        $this->flushHeaders()->getJson(self::PRODUCTS_URL)->assertUnauthorized();
    }

    public function test_the_history_lists_every_change_once_the_outbox_is_relayed(): void
    {
        $token = $this->tokenFor($this->acmeOrganization, self::ALL_PERMISSIONS);
        $references = $this->installDefaultReferences($token);
        $riceId = $this->createRice($token, $references);
        $this->forgetAuthentication();
        $this->withToken($token)->patchJson(self::PRODUCTS_URL.'/'.$riceId, ['sale_price' => '32.00'])->assertOk();

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->forgetAuthentication();
        $this->withToken($token)->getJson(self::PRODUCTS_URL.'/'.$riceId.'/history')
            ->assertOk()
            ->assertJsonCount(3, 'data.entries')
            ->assertJsonCount(2, 'data.price_changes')
            ->assertJsonPath('data.price_changes.1.new_sale_price', '32.00');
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
