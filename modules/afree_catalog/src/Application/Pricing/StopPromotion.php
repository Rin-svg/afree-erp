<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Pricing;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\Promotion;

final class StopPromotion
{
    public function __construct(private readonly AuditTrail $auditTrail) {}

    public function __invoke(string $promotionId): Promotion
    {
        $promotion = Promotion::query()->find($promotionId);

        if (! $promotion instanceof Promotion) {
            throw new CatalogInvalid('Promotion introuvable.', 'promotion_id');
        }

        $promotion->is_active = false;
        $promotion->save();

        $this->auditTrail->record('catalog.promotion.stopped', 'catalog_promotions', $promotion->id);

        return $promotion;
    }
}
