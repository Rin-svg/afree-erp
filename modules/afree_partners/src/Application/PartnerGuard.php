<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerNotFound;
use Illuminate\Database\ConnectionInterface;

/**
 * Checks that a partner exists in the current organization before its
 * contacts or addresses are read or changed.
 *
 * Reads the partner table directly: it belongs to this same module. The query
 * builder bypasses the organization scope, so the filter is written here.
 */
final class PartnerGuard
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly OrganizationContext $organization,
    ) {}

    /** @throws PartnerNotFound */
    public function assertExists(string $partnerId): void
    {
        $this->status($partnerId);
    }

    /** @throws PartnerNotFound|PartnerArchived */
    public function assertActive(string $partnerId): void
    {
        if ($this->status($partnerId) === 'archived') {
            throw PartnerArchived::withId($partnerId);
        }
    }

    private function status(string $partnerId): string
    {
        $status = $this->database->table('afreepartners_partner')
            ->where('organization_id', $this->organization->require())
            ->where('id', $partnerId)
            ->value('status');

        if ($status === null) {
            throw PartnerNotFound::withId($partnerId);
        }

        return (string) $status;
    }
}
