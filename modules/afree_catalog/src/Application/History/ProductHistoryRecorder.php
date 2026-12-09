<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\History;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Catalog\Contracts\Dto\FieldChange;
use Afree\Catalog\Contracts\Dto\ProductHistoryEntry;
use Afree\Catalog\Contracts\Events\ProductArchived;
use Afree\Catalog\Contracts\Events\ProductCreated;
use Afree\Catalog\Contracts\Events\ProductPriceChanged;
use Afree\Catalog\Contracts\Events\ProductUpdated;
use Afree\Catalog\Infrastructure\ProductHistoryLine;
use InvalidArgumentException;

/** Transforme un événement du catalogue en une ligne d'historique. */
final class ProductHistoryRecorder
{
    public function record(EventEnvelope $eventEnvelope): void
    {
        $historyLineValues = match ($eventEnvelope->name) {
            ProductCreated::eventName() => self::valuesForProductCreated(ProductCreated::fromPayload($eventEnvelope->payload)),
            ProductUpdated::eventName() => self::valuesForProductUpdated(ProductUpdated::fromPayload($eventEnvelope->payload)),
            ProductPriceChanged::eventName() => self::valuesForProductPriceChanged(ProductPriceChanged::fromPayload($eventEnvelope->payload)),
            ProductArchived::eventName() => self::valuesForProductArchived(ProductArchived::fromPayload($eventEnvelope->payload)),
            default => throw new InvalidArgumentException("Événement {$eventEnvelope->name} non géré par l'historique du catalogue."),
        };

        ProductHistoryLine::query()->create([
            ...$historyLineValues,
            'message_id' => $eventEnvelope->messageId,
            'occurred_at' => $eventEnvelope->occurredAt,
            'correlation_id' => $eventEnvelope->correlationId,
        ]);
    }

    /** @return array<string, mixed> */
    private static function valuesForProductCreated(ProductCreated $event): array
    {
        return [
            'product_id' => $event->productId,
            'sku' => $event->sku,
            'action' => ProductHistoryEntry::ACTION_CREATED,
            'field_changes' => self::toStoredFieldChanges([
                new FieldChange('name', null, $event->name),
                new FieldChange('type', null, $event->type),
                new FieldChange('sale_price', null, $event->salePrice),
                new FieldChange('currency', null, $event->currency),
            ]),
            'sale_price_after' => $event->salePrice,
            'currency' => $event->currency,
            'actor_id' => $event->actorId,
        ];
    }

    /** @return array<string, mixed> */
    private static function valuesForProductUpdated(ProductUpdated $event): array
    {
        return [
            'product_id' => $event->productId,
            'sku' => $event->sku,
            'action' => ProductHistoryEntry::ACTION_UPDATED,
            'field_changes' => self::toStoredFieldChanges($event->fieldChanges),
            'sale_price_after' => null,
            'currency' => null,
            'actor_id' => $event->actorId,
        ];
    }

    /** @return array<string, mixed> */
    private static function valuesForProductPriceChanged(ProductPriceChanged $event): array
    {
        return [
            'product_id' => $event->productId,
            'sku' => $event->sku,
            'action' => ProductHistoryEntry::ACTION_PRICE_CHANGED,
            'field_changes' => self::toStoredFieldChanges([
                new FieldChange('sale_price', $event->oldSalePrice, $event->newSalePrice),
            ]),
            'sale_price_after' => $event->newSalePrice,
            'currency' => $event->currency,
            'actor_id' => $event->actorId,
        ];
    }

    /** @return array<string, mixed> */
    private static function valuesForProductArchived(ProductArchived $event): array
    {
        return [
            'product_id' => $event->productId,
            'sku' => $event->sku,
            'action' => ProductHistoryEntry::ACTION_ARCHIVED,
            'field_changes' => self::toStoredFieldChanges([
                new FieldChange('status', 'active', 'archived'),
            ]),
            'sale_price_after' => null,
            'currency' => null,
            'actor_id' => $event->actorId,
        ];
    }

    /**
     * @param  list<FieldChange>  $fieldChanges
     * @return list<array{field_name: string, old_value: ?string, new_value: ?string}>
     */
    private static function toStoredFieldChanges(array $fieldChanges): array
    {
        return array_map(
            static fn (FieldChange $fieldChange): array => [
                'field_name' => $fieldChange->fieldName,
                'old_value' => $fieldChange->oldValue,
                'new_value' => $fieldChange->newValue,
            ],
            $fieldChanges,
        );
    }
}
