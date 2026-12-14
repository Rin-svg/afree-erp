<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Unit;

use Afree\Catalog\Application\Events\CatalogEventFactory;
use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\TestCase;

final class CatalogEventFactoryTest extends TestCase
{
    private const ACTOR_ID = '01900000-0000-7000-8000-000000000601';

    private CatalogEventFactory $factory;

    private ProductSummary $rice;

    protected function setUp(): void
    {
        $this->factory = new CatalogEventFactory;
        $this->rice = CatalogFakes::withDemoData()->productQuery->getById(CatalogFakes::DEMO_PRODUCT_RICE_ID);
    }

    public function test_product_created_copies_the_product_fields(): void
    {
        $event = $this->factory->productCreated($this->rice, self::ACTOR_ID);

        $this->assertSame($this->rice->id, $event->productId);
        $this->assertSame('RIZ-25', $event->sku);
        $this->assertSame('Riz 25 kg', $event->name);
        $this->assertSame(ProductSummary::TYPE_STORABLE, $event->type);
        $this->assertSame(CatalogFakes::DEMO_UNIT_BAG_ID, $event->unitId);
        $this->assertSame(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID, $event->taxRateId);
        $this->assertSame('30.00', $event->salePrice);
        $this->assertSame('XAF', $event->currency);
        $this->assertSame(self::ACTOR_ID, $event->actorId);
    }

    public function test_product_created_survives_a_payload_round_trip(): void
    {
        $event = $this->factory->productCreated($this->rice, self::ACTOR_ID);

        $this->assertEquals($event, ProductCreated::fromPayload($event->payload()));
        $this->assertSame('RIZ-25', $event->payload()['sku']);
        $this->assertSame('30.00', $event->payload()['sale_price']);
    }

    public function test_product_created_accepts_a_missing_actor(): void
    {
        $event = $this->factory->productCreated($this->rice, null);

        $this->assertNull($event->actorId);
        $this->assertEquals($event, ProductCreated::fromPayload($event->payload()));
    }

    public function test_product_updated_is_null_when_nothing_changed(): void
    {
        $this->assertNull($this->factory->productUpdated($this->rice, $this->rice, self::ACTOR_ID));
    }

    public function test_product_updated_lists_only_the_changed_fields(): void
    {
        $after = $this->variant(['name' => 'Riz 50 kg', 'salePrice' => '55.00']);

        $event = $this->factory->productUpdated($this->rice, $after, self::ACTOR_ID);

        $this->assertNotNull($event);
        $this->assertSame($this->rice->id, $event->productId);
        $this->assertSame('RIZ-25', $event->sku);
        $this->assertSame(self::ACTOR_ID, $event->actorId);
        $this->assertSame(['name', 'sale_price'], $this->fieldNames($event->fieldChanges));

        $this->assertEquals(new FieldChange('name', 'Riz 25 kg', 'Riz 50 kg'), $event->fieldChanges[0]);
        $this->assertEquals(new FieldChange('sale_price', '30.00', '55.00'), $event->fieldChanges[1]);
    }

    public function test_product_updated_reports_archiving_as_a_status_change(): void
    {
        $after = $this->variant(['status' => ProductSummary::STATUS_ARCHIVED]);

        $event = $this->factory->productUpdated($this->rice, $after, null);

        $this->assertNotNull($event);
        $this->assertSame(['status'], $this->fieldNames($event->fieldChanges));
        $this->assertSame('active', $event->fieldChanges[0]->oldValue);
        $this->assertSame('archived', $event->fieldChanges[0]->newValue);
    }

    public function test_price_changed_is_null_when_price_and_currency_are_unchanged(): void
    {
        $after = $this->variant(['name' => 'Riz 50 kg']);

        $this->assertNull($this->factory->productPriceChanged($this->rice, $after, self::ACTOR_ID));
    }

    public function test_price_changed_carries_old_and_new_price(): void
    {
        $after = $this->variant(['salePrice' => '35.00']);

        $event = $this->factory->productPriceChanged($this->rice, $after, self::ACTOR_ID);

        $this->assertNotNull($event);
        $this->assertSame($this->rice->id, $event->productId);
        $this->assertSame('RIZ-25', $event->sku);
        $this->assertSame('30.00', $event->oldSalePrice);
        $this->assertSame('35.00', $event->newSalePrice);
        $this->assertSame('XAF', $event->currency);
        $this->assertSame(self::ACTOR_ID, $event->actorId);
    }

    public function test_price_changed_is_emitted_when_only_the_currency_changes(): void
    {
        $after = $this->variant(['currency' => 'EUR']);

        $event = $this->factory->productPriceChanged($this->rice, $after, null);

        $this->assertNotNull($event);
        $this->assertSame('30.00', $event->oldSalePrice);
        $this->assertSame('30.00', $event->newSalePrice);
        $this->assertSame('EUR', $event->currency);
    }

    public function test_price_changed_has_a_stable_name_version_and_payload(): void
    {
        $event = $this->factory->productPriceChanged($this->rice, $this->variant(['salePrice' => '35.00']), self::ACTOR_ID);

        $this->assertNotNull($event);
        $this->assertSame('catalog.product_price_changed', ProductPriceChanged::eventName());
        $this->assertSame(1, ProductPriceChanged::eventVersion());
        $this->assertSame(
            [
                'product_id' => $this->rice->id,
                'sku' => 'RIZ-25',
                'old_sale_price' => '30.00',
                'new_sale_price' => '35.00',
                'currency' => 'XAF',
                'actor_id' => self::ACTOR_ID,
            ],
            $event->payload(),
        );
        $this->assertEquals($event, ProductPriceChanged::fromPayload($event->payload()));
    }

    public function test_a_price_change_also_produces_an_update_with_the_sale_price_field(): void
    {
        $after = $this->variant(['salePrice' => '35.00']);

        $priceEvent = $this->factory->productPriceChanged($this->rice, $after, null);
        $updateEvent = $this->factory->productUpdated($this->rice, $after, null);

        $this->assertNotNull($priceEvent);
        $this->assertNotNull($updateEvent);
        $this->assertSame(['sale_price'], $this->fieldNames($updateEvent->fieldChanges));
    }

    public function test_product_archived_copies_the_product_identity(): void
    {
        $event = $this->factory->productArchived($this->rice, self::ACTOR_ID);

        $this->assertSame($this->rice->id, $event->productId);
        $this->assertSame('RIZ-25', $event->sku);
        $this->assertSame(ProductSummary::TYPE_STORABLE, $event->type);
        $this->assertSame(self::ACTOR_ID, $event->actorId);
    }

    /**
     * @param  array{name?: string, status?: string, salePrice?: string, costPrice?: string, currency?: string}  $overrides
     */
    private function variant(array $overrides): ProductSummary
    {
        return new ProductSummary(
            id: $this->rice->id,
            sku: $this->rice->sku,
            name: $overrides['name'] ?? $this->rice->name,
            type: $this->rice->type,
            status: $overrides['status'] ?? $this->rice->status,
            categoryId: $this->rice->categoryId,
            unitId: $this->rice->unitId,
            taxRateId: $this->rice->taxRateId,
            salePrice: $overrides['salePrice'] ?? $this->rice->salePrice,
            costPrice: $overrides['costPrice'] ?? $this->rice->costPrice,
            currency: $overrides['currency'] ?? $this->rice->currency,
        );
    }

    /**
     * @param  list<FieldChange>  $fieldChanges
     * @return list<string>
     */
    private function fieldNames(array $fieldChanges): array
    {
        return array_map(static fn (FieldChange $change): string => $change->fieldName, $fieldChanges);
    }
}
