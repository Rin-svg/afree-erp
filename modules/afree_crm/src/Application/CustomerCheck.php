<?php

declare(strict_types=1);

namespace Afree\Crm\Application;

use Afree\Crm\Domain\CrmInvalid;
use Afree\Partners\Contracts\PartnerDirectory;

/**
 * Checks a partner through the public contract of afree_partners: the CRM
 * never reads the partners' tables. A deal can only be attached to an active
 * customer of the current organization.
 */
final class CustomerCheck
{
    public function __construct(private readonly PartnerDirectory $partners) {}

    /** @throws CrmInvalid */
    public function assertActiveCustomer(string $partnerId): void
    {
        $partner = $this->partners->lookup($partnerId);

        if ($partner === null) {
            throw CrmInvalid::unknownPartner($partnerId);
        }

        if ($partner->status !== 'active') {
            throw CrmInvalid::archivedPartner($partnerId);
        }

        if (! $partner->isCustomer) {
            throw CrmInvalid::partnerIsNotCustomer($partnerId);
        }
    }
}
