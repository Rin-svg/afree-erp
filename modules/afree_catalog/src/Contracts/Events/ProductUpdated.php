<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Events;

use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Catalog\Contracts\Dto\FieldChange;

/**
 * Des informations d'un produit ont changé. Clé d'abonnement : "catalog.product_updated.v1".
 * Seuls les champs réellement modifiés sont dans $fieldChanges.
 *
 * @since 0.1
 */
final readonly class ProductUpdated implements IntegrationEvent
{
    /** @param list<FieldChange> $fieldChanges */
    public function __construct(
        public string $productId,
        public string $sku,
        public array $fieldChanges,
        public ?string $actorId,
    ) {}

    public static function eventName(): string
    {
        return 'catalog.product_updated';
    }

    public static function eventVersion(): int
    {
        return 1;
    }

    public function payload(): array
    {
        return [
            'product_id' => $this->productId,
            'sku' => $this->sku,
            'field_changes' => array_map(
                static fn (FieldChange $fieldChange): array => [
                    'field_name' => $fieldChange->fieldName,
                    'old_value' => $fieldChange->oldValue,
                    'new_value' => $fieldChange->newValue,
                ],
                $this->fieldChanges,
            ),
            'actor_id' => $this->actorId,
        ];
    }

    /** @param array<string, mixed> $payload */
    public static function fromPayload(array $payload): self
    {
        /** @var list<array{field_name: string, old_value: ?string, new_value: ?string}> $storedFieldChanges */
        $storedFieldChanges = $payload['field_changes'] ?? [];

        return new self(
            productId: (string) $payload['product_id'],
            sku: (string) $payload['sku'],
            fieldChanges: array_map(
                static fn (array $storedFieldChange): FieldChange => new FieldChange(
                    $storedFieldChange['field_name'],
                    $storedFieldChange['old_value'],
                    $storedFieldChange['new_value'],
                ),
                $storedFieldChanges,
            ),
            actorId: isset($payload['actor_id']) ? (string) $payload['actor_id'] : null,
        );
    }

    public function hasFieldChanged(string $fieldName): bool
    {
        foreach ($this->fieldChanges as $fieldChange) {
            if ($fieldChange->fieldName === $fieldName) {
                return true;
            }
        }

        return false;
    }
}
