<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

/**
 * Prix unitaire hors taxe retenu par PriceResolver, avec le taux de TVA du produit.
 *
 * @since 0.1
 */
final readonly class ResolvedPrice
{
    public const SOURCE_PRICE_LIST = 'price_list';

    public const SOURCE_PRODUCT = 'product';

    public const SOURCE_PROMOTION = 'promotion';

    public function __construct(
        public string $productId,
        public string $unitPrice,
        public string $currency,
        public string $taxRate,
        public string $source,
        public ?string $priceListId = null,
        public ?string $promotionId = null,
    ) {}

    public function hasPromotion(): bool
    {
        return $this->promotionId !== null;
    }

    public function comesFromPriceList(): bool
    {
        return $this->source === self::SOURCE_PRICE_LIST;
    }
}
