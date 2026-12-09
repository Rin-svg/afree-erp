<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Infrastructure\Partner;

/** Reads one partner of the current organization. */
final class GetPartner
{
    public function __invoke(string $partnerId): Partner
    {
        /** @var Partner|null $partner */
        $partner = Partner::query()->find($partnerId);

        if ($partner === null) {
            throw PartnerNotFound::withId($partnerId);
        }

        return $partner;
    }
}
