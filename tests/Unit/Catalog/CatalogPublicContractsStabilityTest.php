<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Dto\ProductSummary;
use Afree\Catalog\Contracts\Dto\ResolvedPrice;
use Afree\Catalog\Contracts\Dto\TaxRateSummary;
use Afree\Catalog\Contracts\Dto\UnitSummary;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Events\ProductUpdated;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionParameter;

/**
 * Photo figée des contrats publics du catalogue. Si ce test casse, ouvrir une issue
 * "contract-change" avant de modifier la liste (ajout en fin de liste = compatible).
 */
final class CatalogPublicContractsStabilityTest extends TestCase
{
    /** @return array<string, array{class-string, list<string>}> */
    public static function publicClassesAndTheirConstructorFields(): array
    {
        return [
            'ProductSummary' => [ProductSummary::class, ['id', 'sku', 'name', 'type', 'status', 'categoryId', 'unitId', 'taxRateId', 'salePrice', 'costPrice', 'currency']],
            'PriceResolutionRequest' => [PriceResolutionRequest::class, ['productId', 'quantity', 'customerId', 'currency', 'at']],
            'ResolvedPrice' => [ResolvedPrice::class, ['productId', 'unitPrice', 'currency', 'taxRate', 'source', 'priceListId', 'promotionId']],
            'TaxRateSummary' => [TaxRateSummary::class, ['id', 'code', 'name', 'rate', 'isDefault']],
            'UnitSummary' => [UnitSummary::class, ['id', 'code', 'name', 'symbol', 'decimals']],
            'FieldChange' => [FieldChange::class, ['fieldName', 'oldValue', 'newValue']],
            'ProductHistoryEntry' => [ProductHistoryEntry::class, ['id', 'productId', 'sku', 'action', 'fieldChanges', 'occurredAt', 'actorId', 'correlationId']],
            'PriceChangeSummary' => [PriceChangeSummary::class, ['productId', 'oldSalePrice', 'newSalePrice', 'currency', 'changedAt', 'actorId']],
            'ProductCreated' => [ProductCreated::class, ['productId', 'sku', 'name', 'type', 'unitId', 'taxRateId', 'salePrice', 'currency', 'actorId']],
            'ProductUpdated' => [ProductUpdated::class, ['productId', 'sku', 'fieldChanges', 'actorId']],
            'ProductPriceChanged' => [ProductPriceChanged::class, ['productId', 'sku', 'oldSalePrice', 'newSalePrice', 'currency', 'actorId']],
            'ProductArchived' => [ProductArchived::class, ['productId', 'sku', 'type', 'actorId']],
        ];
    }

    /**
     * @param  class-string  $publicClass
     * @param  list<string>  $expectedConstructorFields
     */
    #[DataProvider('publicClassesAndTheirConstructorFields')]
    public function test_public_class_keeps_its_fields_in_the_same_order(string $publicClass, array $expectedConstructorFields): void
    {
        $reflectedClass = new ReflectionClass($publicClass);
        $actualConstructorFields = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName(),
            $reflectedClass->getConstructor()?->getParameters() ?? [],
        );

        $this->assertSame($expectedConstructorFields, $actualConstructorFields);
        $this->assertTrue($reflectedClass->isFinal(), "{$publicClass} doit être final.");
        $this->assertTrue($reflectedClass->isReadOnly(), "{$publicClass} doit être readonly.");
    }
}
