<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Contract;

use Afree\Catalog\Contracts\Dto\UnitSummary;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\TestCase;

final class UnitQueryFakeTest extends TestCase
{
    private const UNKNOWN_ID = '01900000-0000-7000-8000-000000009997';

    private const UNIT_KG_ID = '01900000-0000-7000-8000-000000000102';

    private const UNIT_HOUR_ID = '01900000-0000-7000-8000-000000000103';

    private CatalogFakes $fakes;

    protected function setUp(): void
    {
        $this->fakes = CatalogFakes::withDemoData();
    }

    public function test_demo_unit_is_the_bag_with_no_decimals(): void
    {
        $unit = $this->fakes->unitQuery->findById(CatalogFakes::DEMO_UNIT_BAG_ID);

        $this->assertNotNull($unit);
        $this->assertSame(CatalogFakes::DEMO_UNIT_BAG_ID, $unit->id);
        $this->assertSame('BAG', $unit->code);
        $this->assertSame('Sac', $unit->name);
        $this->assertSame('sac', $unit->symbol);
        $this->assertSame(0, $unit->decimals);
    }

    public function test_find_by_id_returns_null_for_an_unknown_unit(): void
    {
        $this->assertNull($this->fakes->unitQuery->findById(self::UNKNOWN_ID));
    }

    public function test_all_returns_every_unit_sorted_by_code(): void
    {
        $this->fakes->unitQuery
            ->addUnit(new UnitSummary(self::UNIT_KG_ID, 'KG', 'Kilogramme', 'kg', 3))
            ->addUnit(new UnitSummary(self::UNIT_HOUR_ID, 'H', 'Heure', 'h', 2));

        $codes = array_map(
            static fn (UnitSummary $unit): string => $unit->code,
            $this->fakes->unitQuery->all(),
        );

        $this->assertSame(['BAG', 'H', 'KG'], $codes);
    }

    public function test_all_returns_an_empty_list_when_there_is_no_unit(): void
    {
        $this->assertSame([], (new CatalogFakes)->unitQuery->all());
    }

    public function test_adding_a_unit_with_the_same_id_replaces_it(): void
    {
        $this->fakes->unitQuery->addUnit(
            new UnitSummary(CatalogFakes::DEMO_UNIT_BAG_ID, 'BAG', 'Sac renomme', null, 0),
        );

        $unit = $this->fakes->unitQuery->findById(CatalogFakes::DEMO_UNIT_BAG_ID);

        $this->assertNotNull($unit);
        $this->assertSame('Sac renomme', $unit->name);
        $this->assertNull($unit->symbol);
        $this->assertCount(1, $this->fakes->unitQuery->all());
    }

    public function test_every_demo_product_points_to_an_existing_unit(): void
    {
        foreach ($this->fakes->productQuery->search(null) as $product) {
            $this->assertNotNull(
                $this->fakes->unitQuery->findById($product->unitId),
                'Le produit ' . $product->sku . ' pointe vers une unite inexistante',
            );
        }
    }
}