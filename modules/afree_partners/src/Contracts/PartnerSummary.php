<?php

declare(strict_types=1);

namespace Afree\Partners\Contracts;

/**
 * Read-only view of a partner, safe to hand over to other modules through the
 * PartnerDirectory contract. It never exposes the Eloquent model.
 */
final readonly class PartnerSummary
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $isCustomer,
        public bool $isSupplier,
        public string $status,
    ) {}
}
