<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Catalog\Application\Events\CatalogEventFactory;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Events\ProductUpdated;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogEventsTest extends TestCase
{
    private function makeRice(string $name = 'Riz 25 kg', string $salePrice = '30.00'): ProductSummary
    {
        return new ProductSummary(
            id: 'product-rice',
            sku: 'RIZ-25',
            name: $name,
            type: ProductSummary::TYPE_STORABLE,
            status: ProductSummary::STATUS_ACTIVE,
            categoryId: null,
            unitId: 'unit-bag',
            taxRateId: 'tax-standard',
            salePrice: $salePrice,
            costPrice: '22.00',
            currency: 'XAF',
        );
    }

    /** @return array<string, array{class-string<IntegrationEvent>, string}> */
    public static function catalogEventsAndTheirNames(): array
    {
        return [
            'created' => [ProductCreated::class, 'catalog.product_created'],
            'updated' => [ProductUpdated::class, 'catalog.product_updated'],
            'price changed' => [ProductPriceChanged::class, 'catalog.product_price_changed'],
            'archived' => [ProductArchived::class, 'catalog.product_archived'],
        ];
    }

    /** @param class-string<IntegrationEvent> $eventClass */
    #[DataProvider('catalogEventsAndTheirNames')]
    public function test_event_names_follow_the_socle_convention_and_start_at_version_1(string $eventClass, string $expectedEventName): void
    {
        $this->assertSame($expectedEventName, $eventClass::eventName());
        $this->assertSame(1, $eventClass::eventVersion());
        $this->assertMatchesRegularExpression(IntegrationEvent::NAME_PATTERN, $eventClass::eventName());
    }

    public function test_product_created_payload_can_be_read_back(): void
    {
        $productCreated = (new CatalogEventFactory)->productCreated($this->makeRice(), 'user-manager');

        $productCreatedReadBack = ProductCreated::fromPayload($productCreated->payload());

        $this->assertEquals($productCreated, $productCreatedReadBack);
        $this->assertSame('30.00', $productCreated->payload()['sale_price']);
    }

    public function test_product_updated_lists_only_the_fields_that_changed(): void
    {
        $productUpdated = (new CatalogEventFactory)->productUpdated(
            $this->makeRice('Riz 25 kg', '30.00'),
            $this->makeRice('Riz parfumé 25 kg', '32.00'),
            'user-manager',
        );

        $this->assertNotNull($productUpdated);
        $this->assertCount(2, $productUpdated->fieldChanges);
        $this->assertTrue($productUpdated->hasFieldChanged('name'));
        $this->assertTrue($productUpdated->hasFieldChanged('sale_price'));
        $this->assertFalse($productUpdated->hasFieldChanged('unit_id'));
        $this->assertEquals($productUpdated, ProductUpdated::fromPayload($productUpdated->payload()));
    }

    public function test_no_product_updated_event_when_nothing_changed(): void
    {
        $this->assertNull((new CatalogEventFactory)->productUpdated($this->makeRice(), $this->makeRice(), null));
    }

    public function test_price_changed_event_keeps_old_and_new_price(): void
    {
        $productPriceChanged = (new CatalogEventFactory)->productPriceChanged(
            $this->makeRice(salePrice: '30.00'),
            $this->makeRice(salePrice: '32.00'),
            null,
        );

        $this->assertNotNull($productPriceChanged);
        $this->assertSame('30.00', $productPriceChanged->oldSalePrice);
        $this->assertSame('32.00', $productPriceChanged->newSalePrice);
    }

    public function test_no_price_changed_event_when_the_price_stays_the_same(): void
    {
        $this->assertNull((new CatalogEventFactory)->productPriceChanged(
            $this->makeRice('Riz 25 kg'),
            $this->makeRice('Riz parfumé 25 kg'),
            null,
        ));
    }
}
