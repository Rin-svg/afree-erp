<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Domain\ProductAlreadyArchived;
use Afree\Catalog\Domain\ProductStatus;
use Afree\Catalog\Domain\ProductType;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogDomainRulesTest extends TestCase
{
    public function test_product_type_values(): void
    {
        $this->assertSame(['storable', 'consumable', 'service'], ProductType::values());
        $this->assertSame(ProductType::Storable, ProductType::from('storable'));
        /** @var string $unknownType */
        $unknownType = 'unknown';
        $this->assertNull(ProductType::tryFrom($unknownType));
    }

    public function test_product_status_values(): void
    {
        $this->assertSame(['active', 'archived'], ProductStatus::values());
        $this->assertSame(ProductStatus::Archived, ProductStatus::from('archived'));
        /** @var string $deletedStatus */
        $deletedStatus = 'deleted';
        $this->assertNull(ProductStatus::tryFrom($deletedStatus));
    }

    #[DataProvider('invalidCases')]
    public function test_catalog_invalid_carries_the_field(CatalogInvalid $error, string $field): void
    {
        $this->assertInstanceOf(DomainException::class, $error);
        $this->assertSame($field, $error->field);
        $this->assertNotSame('', $error->getMessage());
    }

    /** @return iterable<string, array{CatalogInvalid, string}> */
    public static function invalidCases(): iterable
    {
        yield 'duplicate sku' => [CatalogInvalid::duplicateSku('RIZ-25'), 'sku'];
        yield 'unknown unit' => [CatalogInvalid::unknownUnit(), 'unit_id'];
        yield 'unknown tax rate' => [CatalogInvalid::unknownTaxRate(), 'tax_rate_id'];
        yield 'unknown category' => [CatalogInvalid::unknownCategory(), 'category_id'];
        yield 'unknown parent product' => [CatalogInvalid::unknownParentProduct(), 'parent_product_id'];
        yield 'variant of variant' => [CatalogInvalid::variantOfVariant(), 'parent_product_id'];
        yield 'category cycle' => [CatalogInvalid::categoryCycle(), 'parent_id'];
        yield 'duplicate category' => [CatalogInvalid::duplicateCategory('Riz'), 'name'];
        yield 'duplicate code' => [CatalogInvalid::duplicateCode('PL-1'), 'code'];
        yield 'currency mismatch' => [CatalogInvalid::currencyMismatch('XAF'), 'currency'];
        yield 'invalid period' => [CatalogInvalid::invalidPeriod(), 'ends_on'];
        yield 'promotion without target' => [CatalogInvalid::promotionWithoutTarget(), 'product_id'];
        yield 'compare count' => [CatalogInvalid::compareCount(2, 4), 'products'];
        yield 'invalid csv header' => [CatalogInvalid::invalidCsvHeader(), 'file'];
        yield 'too many rows' => [CatalogInvalid::tooManyRows(500), 'file'];
    }

    public function test_messages_embed_their_parameters(): void
    {
        $this->assertStringContainsString('RIZ-25', CatalogInvalid::duplicateSku('RIZ-25')->getMessage());
        $this->assertStringContainsString('Riz', CatalogInvalid::duplicateCategory('Riz')->getMessage());
        $this->assertStringContainsString('PL-1', CatalogInvalid::duplicateCode('PL-1')->getMessage());
        $this->assertStringContainsString('XAF', CatalogInvalid::currencyMismatch('XAF')->getMessage());
        $this->assertStringContainsString('500', CatalogInvalid::tooManyRows(500)->getMessage());

        $compare = CatalogInvalid::compareCount(2, 4)->getMessage();
        $this->assertStringContainsString('2', $compare);
        $this->assertStringContainsString('4', $compare);
    }

    public function test_archived_product_error_names_the_sku(): void
    {
        $error = ProductAlreadyArchived::withSku('RIZ-25');

        $this->assertInstanceOf(DomainException::class, $error);
        $this->assertStringContainsString('RIZ-25', $error->getMessage());
    }
}
