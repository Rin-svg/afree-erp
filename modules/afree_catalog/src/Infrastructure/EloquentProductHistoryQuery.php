<?php

declare(strict_types=1);

namespace Afree\Catalog\Infrastructure;

use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Services\ProductHistoryQuery;
use DateTimeImmutable;

final class EloquentProductHistoryQuery implements ProductHistoryQuery
{
    public const int MAXIMUM_LIMIT = 500;

    public function historyOfProduct(string $productId, int $limit = 50): array
    {
        $historyLines = ProductHistoryLine::query()
            ->where('product_id', $productId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, self::MAXIMUM_LIMIT)))
            ->get();

        $historyEntries = [];
        foreach ($historyLines as $historyLine) {
            $historyEntries[] = self::toHistoryEntry($historyLine);
        }

        return $historyEntries;
    }

    private static function toHistoryEntry(ProductHistoryLine $historyLine): ProductHistoryEntry
    {
        return new ProductHistoryEntry(
            id: $historyLine->id,
            productId: $historyLine->product_id,
            sku: $historyLine->sku,
            action: $historyLine->action,
            fieldChanges: array_map(
                static fn (array $storedFieldChange): FieldChange => new FieldChange(
                    $storedFieldChange['field_name'],
                    $storedFieldChange['old_value'],
                    $storedFieldChange['new_value'],
                ),
                $historyLine->field_changes,
            ),
            occurredAt: DateTimeImmutable::createFromInterface($historyLine->occurred_at),
            actorId: $historyLine->actor_id,
            correlationId: $historyLine->correlation_id,
        );
    }
}
