<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

use DateTimeImmutable;

/**
 * Une ligne de l'historique d'un produit.
 *
 * @since 0.1
 */
final readonly class ProductHistoryEntry
{
    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_PRICE_CHANGED = 'price_changed';

    public const ACTION_ARCHIVED = 'archived';

    /** @param list<FieldChange> $fieldChanges */
    public function __construct(
        public string $id,
        public string $productId,
        public string $sku,
        public string $action,
        public array $fieldChanges,
        public DateTimeImmutable $occurredAt,
        public ?string $actorId,
        public ?string $correlationId,
    ) {}
}
