<?php

declare(strict_types=1);

namespace Afree\Catalog\Application\Pricing;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Catalog\Domain\CatalogInvalid;
use Afree\Catalog\Infrastructure\PriceList;

final class CreatePriceList
{
    public function __construct(private readonly AuditTrail $auditTrail) {}

    /** @param array<string, mixed> $priceListData validated input */
    public function __invoke(array $priceListData): PriceList
    {
        $validFrom = $priceListData['valid_from'] ?? null;
        $validUntil = $priceListData['valid_until'] ?? null;

        if ($validFrom !== null && $validUntil !== null && (string) $validUntil < (string) $validFrom) {
            throw CatalogInvalid::invalidPeriod();
        }

        $priceList = PriceList::query()->create([
            'name' => trim((string) $priceListData['name']),
            'currency' => strtoupper((string) ($priceListData['currency'] ?? 'XAF')),
            'customer_id' => $priceListData['customer_id'] ?? null,
            'valid_from' => $validFrom,
            'valid_until' => $validUntil,
            'is_active' => (bool) ($priceListData['is_active'] ?? true),
        ]);

        $this->auditTrail->record('catalog.price_list.created', 'catalog_price_lists', $priceList->id, [
            'after' => $priceList->only(['name', 'currency', 'customer_id', 'valid_from', 'valid_until']),
        ]);

        return $priceList;
    }
}
