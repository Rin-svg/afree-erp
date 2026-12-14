<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Contract;

use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use Afree\Catalog\Contracts\Testing\InMemoryProductHistory;
use DateTimeImmutable;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

final class ProductHistoryFakeTest extends TestCase
{
    private const OTHER_PRODUCT_ID = '01900000-0000-7000-8000-000000000399';

    private const UNKNOWN_PRODUCT_ID = '01900000-0000-7000-8000-000000009996';

    private const ACTOR_ID = '01900000-0000-7000-8000-000000000601';

    private CatalogFakes $fakes;

    private InMemoryProductHistory $history;

    protected function setUp(): void
    {
        $this->fakes = CatalogFakes::withDemoData();
        $this->history = $this->fakes->productHistory;
    }

    public function test_history_is_empty_for_a_product_without_entries(): void
    {
        $this->assertSame([], $this->history->historyOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID));
    }

    public function test_history_is_sorted_from_newest_to_oldest(): void
    {
        $this->history
            ->addHistoryEntry($this->entry('h2', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_UPDATED, '2026-11-10T09:00:00+00:00'))
            ->addHistoryEntry($this->entry('h3', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_ARCHIVED, '2026-11-20T09:00:00+00:00'))
            ->addHistoryEntry($this->entry('h1', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_CREATED, '2026-11-01T09:00:00+00:00'));

        $ids = array_map(
            static fn (ProductHistoryEntry $entry): string => $entry->id,
            $this->history->historyOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID),
        );

        $this->assertSame(['h3', 'h2', 'h1'], $ids);
    }

    public function test_history_only_contains_entries_of_the_requested_product(): void
    {
        $this->history
            ->addHistoryEntry($this->entry('h1', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_CREATED, '2026-11-01T09:00:00+00:00'))
            ->addHistoryEntry($this->entry('h2', self::OTHER_PRODUCT_ID, ProductHistoryEntry::ACTION_CREATED, '2026-11-02T09:00:00+00:00'));

        $entries = $this->history->historyOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID);

        $this->assertCount(1, $entries);
        $this->assertSame('h1', $entries[0]->id);
        $this->assertSame([], $this->history->historyOfProduct(self::UNKNOWN_PRODUCT_ID));
    }

    public function test_history_respects_the_limit_and_keeps_the_most_recent(): void
    {
        $this->history
            ->addHistoryEntry($this->entry('h1', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_CREATED, '2026-11-01T09:00:00+00:00'))
            ->addHistoryEntry($this->entry('h2', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_UPDATED, '2026-11-02T09:00:00+00:00'))
            ->addHistoryEntry($this->entry('h3', CatalogFakes::DEMO_PRODUCT_RICE_ID, ProductHistoryEntry::ACTION_UPDATED, '2026-11-03T09:00:00+00:00'));

        $entries = $this->history->historyOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID, 2);

        $this->assertSame(['h3', 'h2'], array_map(static fn (ProductHistoryEntry $entry): string => $entry->id, $entries));
    }

    public function test_history_entry_keeps_field_changes_actor_and_correlation_id(): void
    {
        $this->history->addHistoryEntry(new ProductHistoryEntry(
            id: 'h1',
            productId: CatalogFakes::DEMO_PRODUCT_RICE_ID,
            sku: 'RIZ-25',
            action: ProductHistoryEntry::ACTION_PRICE_CHANGED,
            fieldChanges: [new FieldChange('sale_price', '30.00', '35.00')],
            occurredAt: $this->at('2026-11-05T09:00:00+00:00'),
            actorId: self::ACTOR_ID,
            correlationId: 'corr-123',
        ));

        $entry = $this->history->historyOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID)[0];

        $this->assertSame('RIZ-25', $entry->sku);
        $this->assertSame(ProductHistoryEntry::ACTION_PRICE_CHANGED, $entry->action);
        $this->assertEquals([new FieldChange('sale_price', '30.00', '35.00')], $entry->fieldChanges);
        $this->assertSame(self::ACTOR_ID, $entry->actorId);
        $this->assertSame('corr-123', $entry->correlationId);
    }

    public function test_price_changes_are_sorted_from_oldest_to_newest_and_first_has_no_old_price(): void
    {
        $this->history
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, '30.00', '35.00', '2026-11-10T09:00:00+00:00'))
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, null, '30.00', '2026-11-01T09:00:00+00:00'))
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, '35.00', '32.00', '2026-11-20T09:00:00+00:00'));

        $changes = $this->history->priceChangesOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID);

        $this->assertSame(['30.00', '35.00', '32.00'], array_map(static fn (PriceChangeSummary $change): string => $change->newSalePrice, $changes));
        $this->assertNull($changes[0]->oldSalePrice);
        $this->assertSame('30.00', $changes[1]->oldSalePrice);
    }

    public function test_price_changes_only_contain_the_requested_product(): void
    {
        $this->history
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, null, '30.00', '2026-11-01T09:00:00+00:00'))
            ->addPriceChange($this->priceChange(self::OTHER_PRODUCT_ID, null, '99.00', '2026-11-02T09:00:00+00:00'));

        $this->assertCount(1, $this->history->priceChangesOfProduct(CatalogFakes::DEMO_PRODUCT_RICE_ID));
        $this->assertSame([], $this->history->priceChangesOfProduct(self::UNKNOWN_PRODUCT_ID));
    }

    public function test_sale_price_is_null_before_the_product_existed(): void
    {
        $this->addRicePriceHistory();

        $this->assertNull($this->history->salePriceAt(CatalogFakes::DEMO_PRODUCT_RICE_ID, $this->at('2026-10-31T23:59:59+00:00')));
    }

    public function test_sale_price_at_the_exact_instant_of_a_change_is_the_new_price(): void
    {
        $this->addRicePriceHistory();

        $this->assertSame('30.00', $this->history->salePriceAt(CatalogFakes::DEMO_PRODUCT_RICE_ID, $this->at('2026-11-01T09:00:00+00:00')));
        $this->assertSame('35.00', $this->history->salePriceAt(CatalogFakes::DEMO_PRODUCT_RICE_ID, $this->at('2026-11-10T09:00:00+00:00')));
    }

    public function test_sale_price_between_two_changes_is_the_earlier_new_price(): void
    {
        $this->addRicePriceHistory();

        $this->assertSame('30.00', $this->history->salePriceAt(CatalogFakes::DEMO_PRODUCT_RICE_ID, $this->at('2026-11-05T12:00:00+00:00')));
    }

    public function test_sale_price_after_the_last_change_is_the_latest_price(): void
    {
        $this->addRicePriceHistory();

        $this->assertSame('35.00', $this->history->salePriceAt(CatalogFakes::DEMO_PRODUCT_RICE_ID, $this->at('2027-01-01T00:00:00+00:00')));
    }

    public function test_sale_price_is_null_for_a_product_without_price_history(): void
    {
        $this->addRicePriceHistory();

        $this->assertNull($this->history->salePriceAt(self::UNKNOWN_PRODUCT_ID, $this->at('2026-12-01T00:00:00+00:00')));
    }

    public function test_the_same_fake_serves_both_history_contracts_from_the_container(): void
    {
        $container = new Container;
        $this->fakes->registerInContainer($container);

        $this->assertSame($this->history, $container->make(ProductHistoryQuery::class));
        $this->assertSame($this->history, $container->make(ProductPriceHistoryQuery::class));
    }

    private function addRicePriceHistory(): void
    {
        $this->history
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, null, '30.00', '2026-11-01T09:00:00+00:00'))
            ->addPriceChange($this->priceChange(CatalogFakes::DEMO_PRODUCT_RICE_ID, '30.00', '35.00', '2026-11-10T09:00:00+00:00'));
    }

    private function at(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }

    private function entry(string $id, string $productId, string $action, string $date): ProductHistoryEntry
    {
        return new ProductHistoryEntry($id, $productId, 'RIZ-25', $action, [], $this->at($date), null, null);
    }

    private function priceChange(string $productId, ?string $oldPrice, string $newPrice, string $date): PriceChangeSummary
    {
        return new PriceChangeSummary($productId, $oldPrice, $newPrice, 'XAF', $this->at($date), null);
    }
}
