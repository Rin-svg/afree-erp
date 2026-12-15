<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Catalog\CatalogServiceProvider;
use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Events\ProductUpdated;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Historique des produits (afree_catalog, partie de Fabila) : les événements du catalogue
 * passent par l'outbox, le listener du module les enregistre une seule fois, par organisation.
 */
final class CatalogProductHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const string RICE_PRODUCT_ID = '01900000-0000-7000-8000-000000000301';

    private const string MANAGER_USER_ID = '01900000-0000-7000-8000-000000000901';

    private string $organizationAcme;

    private string $organizationOther;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_catalog'])->assertSuccessful();
        $this->app->register(CatalogServiceProvider::class);
        $this->organizationAcme = (string) Str::uuid();
        $this->organizationOther = (string) Str::uuid();
    }

    public function test_the_whole_life_of_a_product_is_recorded_in_its_history(): void
    {
        $this->publishRiceLifecycleInAcme();

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $history = $this->runInOrganization(
            $this->organizationAcme,
            fn (): array => $this->app->make(ProductHistoryQuery::class)->historyOfProduct(self::RICE_PRODUCT_ID),
        );

        $this->assertSame(
            [
                ProductHistoryEntry::ACTION_ARCHIVED,
                ProductHistoryEntry::ACTION_UPDATED,
                ProductHistoryEntry::ACTION_PRICE_CHANGED,
                ProductHistoryEntry::ACTION_CREATED,
            ],
            array_map(static fn (ProductHistoryEntry $entry): string => $entry->action, $history),
        );
        $this->assertSame(self::MANAGER_USER_ID, $history[0]->actorId);
        $this->assertSame('name', $history[1]->fieldChanges[0]->fieldName);
        $this->assertSame('Riz parfumé 25 kg', $history[1]->fieldChanges[0]->newValue);
    }

    public function test_the_sale_price_can_be_read_at_any_past_date(): void
    {
        $this->publishRiceLifecycleInAcme();
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $priceHistoryQuery = $this->app->make(ProductPriceHistoryQuery::class);

        $priceChanges = $this->runInOrganization(
            $this->organizationAcme,
            fn (): array => $priceHistoryQuery->priceChangesOfProduct(self::RICE_PRODUCT_ID),
        );
        $this->assertCount(2, $priceChanges);
        $this->assertNull($priceChanges[0]->oldSalePrice);
        $this->assertSame('30.00', $priceChanges[0]->newSalePrice);
        $this->assertSame('30.00', $priceChanges[1]->oldSalePrice);
        $this->assertSame('32.00', $priceChanges[1]->newSalePrice);

        $this->runInOrganization($this->organizationAcme, function () use ($priceHistoryQuery): void {
            $this->assertNull($priceHistoryQuery->salePriceAt(self::RICE_PRODUCT_ID, new DateTimeImmutable('2026-10-31 23:00:00')));
            $this->assertSame('30.00', $priceHistoryQuery->salePriceAt(self::RICE_PRODUCT_ID, new DateTimeImmutable('2026-11-10 12:00:00')));
            $this->assertSame('32.00', $priceHistoryQuery->salePriceAt(self::RICE_PRODUCT_ID, new DateTimeImmutable('2026-12-01 12:00:00')));
        });
    }

    public function test_a_redelivered_event_is_recorded_only_once(): void
    {
        $messageId = $this->publishInOrganization($this->organizationAcme, $this->riceCreatedEvent());
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, DB::table('catalog_product_history')->where('message_id', $messageId)->count());
    }

    public function test_another_organization_cannot_see_the_history(): void
    {
        $this->publishInOrganization($this->organizationAcme, $this->riceCreatedEvent());
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $historySeenByOtherOrganization = $this->runInOrganization(
            $this->organizationOther,
            fn (): array => $this->app->make(ProductHistoryQuery::class)->historyOfProduct(self::RICE_PRODUCT_ID),
        );

        $this->assertSame([], $historySeenByOtherOrganization);
        $this->assertDatabaseHas('catalog_product_history', [
            'product_id' => self::RICE_PRODUCT_ID,
            'organization_id' => $this->organizationAcme,
        ]);
    }

    public function test_an_event_from_a_transaction_that_does_not_commit_leaves_no_history(): void
    {
        try {
            $this->runInOrganization($this->organizationAcme, function (): void {
                DB::transaction(function (): void {
                    $this->app->make(EventPublisher::class)->publish($this->riceCreatedEvent());

                    throw new RuntimeException('product creation failed');
                });
            });
        } catch (RuntimeException) {
        }

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(0, DB::table('catalog_product_history')->count());
    }

    private function publishRiceLifecycleInAcme(): void
    {
        $this->travelTo(Carbon::parse('2026-11-01 08:00:00'));
        $this->publishInOrganization($this->organizationAcme, $this->riceCreatedEvent());

        $this->travelTo(Carbon::parse('2026-11-20 08:00:00'));
        $this->publishInOrganization($this->organizationAcme, new ProductPriceChanged(
            productId: self::RICE_PRODUCT_ID,
            sku: 'RIZ-25',
            oldSalePrice: '30.00',
            newSalePrice: '32.00',
            currency: 'XAF',
            actorId: self::MANAGER_USER_ID,
        ));

        $this->travelTo(Carbon::parse('2026-11-25 08:00:00'));
        $this->publishInOrganization($this->organizationAcme, new ProductUpdated(
            productId: self::RICE_PRODUCT_ID,
            sku: 'RIZ-25',
            fieldChanges: [new FieldChange('name', 'Riz 25 kg', 'Riz parfumé 25 kg')],
            actorId: self::MANAGER_USER_ID,
        ));

        $this->travelTo(Carbon::parse('2026-12-02 08:00:00'));
        $this->publishInOrganization($this->organizationAcme, new ProductArchived(
            productId: self::RICE_PRODUCT_ID,
            sku: 'RIZ-25',
            type: 'storable',
            actorId: self::MANAGER_USER_ID,
        ));

        $this->travelTo(Carbon::parse('2026-12-02 09:00:00'));
    }

    private function riceCreatedEvent(): ProductCreated
    {
        return new ProductCreated(
            productId: self::RICE_PRODUCT_ID,
            sku: 'RIZ-25',
            name: 'Riz 25 kg',
            type: 'storable',
            unitId: 'unit-bag',
            taxRateId: 'tax-standard',
            salePrice: '30.00',
            currency: 'XAF',
            actorId: self::MANAGER_USER_ID,
        );
    }

    private function publishInOrganization(string $organizationId, IntegrationEvent $event): string
    {
        return $this->runInOrganization(
            $organizationId,
            fn (): string => $this->app->make(EventPublisher::class)->publish($event),
        );
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult
     */
    private function runInOrganization(string $organizationId, callable $work): mixed
    {
        return $this->app->make(OrganizationContext::class)->runAs($organizationId, $work);
    }
}
