<?php

declare(strict_types=1);

namespace Afree\Catalog\Tests\Contract;

use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Afree\Catalog\Contracts\Testing\CatalogFakes;
use PHPUnit\Framework\TestCase;

final class TaxRateQueryFakeTest extends TestCase
{
    private const UNKNOWN_ID = '01900000-0000-7000-8000-000000009998';

    private CatalogFakes $fakes;

    protected function setUp(): void
    {
        $this->fakes = CatalogFakes::withDemoData();
    }

    public function test_standard_rate_is_19_25_percent_as_a_decimal_string(): void
    {
        $rate = $this->fakes->taxRateQuery->findById(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID);

        $this->assertNotNull($rate);
        $this->assertSame(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID, $rate->id);
        $this->assertSame('TVA1925', $rate->code);
        $this->assertSame('19.2500', $rate->rate);
        $this->assertIsString($rate->rate);
        $this->assertTrue($rate->isDefault);
    }

    public function test_exempt_rate_is_zero_and_not_default(): void
    {
        $rate = $this->fakes->taxRateQuery->findById(CatalogFakes::DEMO_TAX_RATE_EXEMPT_ID);

        $this->assertNotNull($rate);
        $this->assertSame('TVA0', $rate->code);
        $this->assertSame('0.0000', $rate->rate);
        $this->assertFalse($rate->isDefault);
    }

    public function test_find_by_id_returns_null_for_an_unknown_rate(): void
    {
        $this->assertNull($this->fakes->taxRateQuery->findById(self::UNKNOWN_ID));
    }

    public function test_get_default_returns_the_standard_rate(): void
    {
        $default = $this->fakes->taxRateQuery->getDefault();

        $this->assertNotNull($default);
        $this->assertSame(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID, $default->id);
    }

    public function test_get_default_returns_null_when_no_rate_is_default(): void
    {
        $fakes = new CatalogFakes;
        $fakes->taxRateQuery->addTaxRate(
            new TaxRateSummary(CatalogFakes::DEMO_TAX_RATE_EXEMPT_ID, 'TVA0', 'Exonéré', '0.0000', false),
        );

        $this->assertNull($fakes->taxRateQuery->getDefault());
    }

    public function test_all_returns_every_rate_sorted_by_code(): void
    {
        $codes = array_map(
            static fn (TaxRateSummary $rate): string => $rate->code,
            $this->fakes->taxRateQuery->all(),
        );

        $this->assertSame(['TVA0', 'TVA1925'], $codes);
    }

    public function test_all_returns_an_empty_list_when_there_is_no_rate(): void
    {
        $this->assertSame([], (new CatalogFakes)->taxRateQuery->all());
    }

    public function test_every_demo_product_points_to_an_existing_tax_rate(): void
    {
        foreach ($this->fakes->productQuery->search(null) as $product) {
            $this->assertNotNull(
                $this->fakes->taxRateQuery->findById($product->taxRateId),
                'Le produit ' . $product->sku . ' pointe vers un taux de TVA inexistant',
            );
        }
    }

    public function test_resolved_price_carries_the_tax_rate_of_the_product(): void
    {
        $resolved = $this->fakes->priceResolver->resolve(
            new PriceResolutionRequest(CatalogFakes::DEMO_PRODUCT_RICE_ID, '5.000'),
        );
        $rate = $this->fakes->taxRateQuery->findById(CatalogFakes::DEMO_TAX_RATE_STANDARD_ID);

        $this->assertNotNull($rate);
        $this->assertSame($rate->rate, $resolved->taxRate);
    }
}