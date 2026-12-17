<?php

declare(strict_types=1);

namespace Afree\Partners;

use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Partners\Infrastructure\Partner;

/** Implementation of the public contract, registered through the manifest. */
final class PartnerDirectoryLookup implements PartnerDirectory
{
    public function exists(string $partnerId): bool
    {
        return Partner::query()->whereKey($partnerId)->exists();
    }

    public function lookup(string $partnerId): ?PartnerSummary
    {
        /** @var Partner|null $partner */
        $partner = Partner::query()->find($partnerId);

        if ($partner === null) {
            return null;
        }

        return new PartnerSummary(
            $partner->id,
            $partner->name,
            $partner->is_customer,
            $partner->is_supplier,
            $partner->status,
        );
    }

    public function searchCustomers(?string $term = null, int $limit = 25): array
    {
        return $this->searchByRole('is_customer', $term, $limit);
    }

    public function searchSuppliers(?string $term = null, int $limit = 25): array
    {
        return $this->searchByRole('is_supplier', $term, $limit);
    }

    /**
     * @param  'is_customer'|'is_supplier'  $roleColumn
     * @return list<PartnerSummary>
     */
    private function searchByRole(string $roleColumn, ?string $term, int $limit): array
    {
        $query = Partner::query()
            ->where($roleColumn, true)
            ->where('status', 'active')
            ->orderBy('name')
            ->orderBy('id')
            ->limit(max(1, min($limit, 100)));

        if ($term !== null && trim($term) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($term)));
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", ['%'.$escaped.'%']);
        }

        return $query->get()
            ->map(static fn (Partner $partner): PartnerSummary => new PartnerSummary(
                $partner->id,
                $partner->name,
                $partner->is_customer,
                $partner->is_supplier,
                $partner->status,
            ))
            ->all();
    }
}
