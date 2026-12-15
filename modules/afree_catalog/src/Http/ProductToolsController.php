<?php

declare(strict_types=1);

namespace Afree\Catalog\Http;

use Afree\Catalog\Application\Products\CompareProducts;
use Afree\Catalog\Application\Products\ImportProducts;
use Afree\Catalog\Application\Products\ImportReport;
use Afree\Catalog\Contracts\Dto\PriceChangeSummary;
use Afree\Catalog\Contracts\Dto\PriceResolutionRequest;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Services\PriceResolver;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use Afree\Catalog\Contracts\Services\ProductPriceHistoryQuery;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/** Price resolution, history, comparison and CSV import of products. */
final class ProductToolsController
{
    use MapsCatalogErrors;

    public function price(string $product, Request $request, PriceResolver $priceResolver): JsonResponse
    {
        /** @var array{customer?: string, qty?: string, currency?: string, date?: string} $query */
        $query = $request->validate([
            'customer' => ['sometimes', 'uuid'],
            'qty' => ['sometimes', 'regex:/^[0-9]{1,11}(?:\.[0-9]{1,3})?$/'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $resolvedPrice = $priceResolver->resolve(new PriceResolutionRequest(
            productId: $product,
            quantity: $query['qty'] ?? '1',
            customerId: $query['customer'] ?? null,
            currency: isset($query['currency']) ? strtoupper($query['currency']) : null,
            at: isset($query['date']) ? new DateTimeImmutable($query['date']) : null,
        ));

        return new JsonResponse(['data' => [
            'product_id' => $resolvedPrice->productId,
            'unit_price' => $resolvedPrice->unitPrice,
            'currency' => $resolvedPrice->currency,
            'tax_rate' => $resolvedPrice->taxRate,
            'source' => $resolvedPrice->source,
            'price_list_id' => $resolvedPrice->priceListId,
            'promotion_id' => $resolvedPrice->promotionId,
        ]]);
    }

    public function history(string $product, ProductHistoryQuery $productHistoryQuery, ProductPriceHistoryQuery $productPriceHistoryQuery): JsonResponse
    {
        return new JsonResponse(['data' => [
            'entries' => array_map(static fn (ProductHistoryEntry $entry): array => [
                'id' => $entry->id,
                'action' => $entry->action,
                'field_changes' => array_map(static fn ($fieldChange): array => [
                    'field_name' => $fieldChange->fieldName,
                    'old_value' => $fieldChange->oldValue,
                    'new_value' => $fieldChange->newValue,
                ], $entry->fieldChanges),
                'occurred_at' => $entry->occurredAt->format(DATE_ATOM),
                'actor_id' => $entry->actorId,
            ], $productHistoryQuery->historyOfProduct($product)),
            'price_changes' => array_map(static fn (PriceChangeSummary $priceChange): array => [
                'old_sale_price' => $priceChange->oldSalePrice,
                'new_sale_price' => $priceChange->newSalePrice,
                'currency' => $priceChange->currency,
                'changed_at' => $priceChange->changedAt->format(DATE_ATOM),
            ], $productPriceHistoryQuery->priceChangesOfProduct($product)),
        ]]);
    }

    public function compare(Request $request, CompareProducts $compareProducts): JsonResponse
    {
        /** @var array{ids: list<string>} $input */
        $input = $request->validate([
            'ids' => ['required', 'array', 'min:2', 'max:4'],
            'ids.*' => ['required', 'uuid'],
        ]);

        return new JsonResponse(['data' => $this->mapCatalogErrors(static fn (): array => $compareProducts($input['ids']))]);
    }

    public function import(Request $request, ImportProducts $importProducts): JsonResponse
    {
        $request->validate([
            'file' => ['required_without:csv', 'file', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel', 'max:2048'],
            'csv' => ['required_without:file', 'string', 'max:2000000'],
        ]);

        $uploadedFile = $request->file('file');
        $csvContent = $uploadedFile instanceof UploadedFile ? (string) $uploadedFile->get() : (string) $request->input('csv');
        $userId = $request->user()?->getAuthIdentifier();

        $importReport = $this->mapCatalogErrors(static fn (): ImportReport => $importProducts($csvContent, $userId === null ? null : (string) $userId));

        return new JsonResponse(['data' => $importReport->toApiArray()]);
    }
}
