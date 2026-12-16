<?php

declare(strict_types=1);

namespace Afree\Sales\Application;

use Afree\Partners\Contracts\PartnerDirectory;
use Afree\Partners\Contracts\PartnerSummary;
use Afree\Sales\Domain\SalesInvalid;

/**
 * Checks a customer through the public contract of afree_partners: the sales
 * module never reads the partners' tables. A quote or order can only target an
 * active customer of the current organization.
 */
final class CustomerCheck
{
    public function __construct(private readonly PartnerDirectory $partners) {}

    /** @throws SalesInvalid */
    public function assertActiveCustomer(string $customerId): PartnerSummary
    {
        $customerId = trim($customerId);

        if ($customerId === '') {
            throw SalesInvalid::missingCustomer();
        }

        $customer = $this->partners->lookup($customerId);

        if ($customer === null) {
            throw SalesInvalid::unknownCustomer($customerId);
        }

        if ($customer->status !== 'active') {
            throw SalesInvalid::archivedCustomer($customerId);
        }

        if (! $customer->isCustomer) {
            throw SalesInvalid::customerIsNotCustomer($customerId);
        }

        return $customer;
    }
}
