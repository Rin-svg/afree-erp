<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

/**
 * Vue publique d'un produit, renvoyée par ProductQuery.
 * Les montants sont des chaînes décimales ("1250.00"), jamais des float.
 *
 * @since 0.1
 */
final readonly class ProductSummary
{
    public const TYPE_STORABLE = 'storable';

    public const TYPE_CONSUMABLE = 'consumable';

    public const TYPE_SERVICE = 'service';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    public function __construct(
        public string $id,
        public string $sku,
        public string $name,
        public string $type,
        public string $status,
        public ?string $categoryId,
        public string $unitId,
        public string $taxRateId,
        public string $salePrice,
        public string $costPrice,
        public string $currency,
    ) {}

    public function isSellable(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isStorable(): bool
    {
        return $this->type === self::TYPE_STORABLE;
    }
}
