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
}
