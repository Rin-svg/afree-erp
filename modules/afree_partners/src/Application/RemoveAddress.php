<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Address;
use Illuminate\Database\ConnectionInterface;

/**
 * Removes an address. If it was the default of its type, the oldest remaining
 * address of the same type becomes the default.
 */
final class RemoveAddress
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $partnerId, string $addressId): void
    {
        $this->database->transaction(function () use ($partnerId, $addressId): void {
            $this->partners->assertActive($partnerId);

            /** @var Address $address */
            $address = Address::query()->where('partner_id', $partnerId)->findOrFail($addressId);
            $wasDefault = $address->is_default;
            $snapshot = $address->only(['partner_id', 'type', 'city', 'country']);
            $address->delete();

            if ($wasDefault) {
                Address::query()->where('partner_id', $partnerId)->where('type', $snapshot['type'])
                    ->oldest()->first()?->update(['is_default' => true]);
            }

            $this->audit->record('partners.address.removed', 'afreepartners_address', $addressId, ['before' => $snapshot]);
        });
    }
}
