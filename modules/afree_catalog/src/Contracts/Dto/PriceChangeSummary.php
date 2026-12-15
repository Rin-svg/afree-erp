<?php

declare(strict_types=1);

namespace Afree\Catalog\Contracts\Dto;

use DateTimeImmutable;

/** @since 0.1 */
final readonly class PriceChangeSummary
{
    public function __construct(
        public string $productId,
        public ?string $oldSalePrice,
        public string $newSalePrice,
        public string $currency,
        public DateTimeImmutable $changedAt,
        public ?string $actorId,
    ) {}
}
