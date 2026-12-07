<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Address;
use Illuminate\Database\ConnectionInterface;

/**
 * Adds an address to an active partner. For each type (billing, delivery) the
 * first address is the default one; a new default replaces the previous one.
 *
 * Can be called inside the partner creation transaction (Yann's use case):
 * Laravel nests it as a savepoint, so an invalid address cancels everything.
 */
final class AddAddress
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $partnerId, array $data): Address
    {
        return $this->database->transaction(function () use ($partnerId, $data): Address {
            $this->partners->assertActive($partnerId);

            $type = (string) $data['type'];
            $sameType = Address::query()->where('partner_id', $partnerId)->where('type', $type);
            $isDefault = ! (clone $sameType)->exists() || (bool) ($data['is_default'] ?? false);

            if ($isDefault) {
                (clone $sameType)->update(['is_default' => false]);
            }

            $address = Address::query()->create([
                ...$data,
                'partner_id' => $partnerId,
                'country' => strtoupper((string) $data['country']),
                'is_default' => $isDefault,
            ]);

            $this->audit->record('partners.address.added', 'afreepartners_address', $address->id, [
                'after' => $address->only(['partner_id', 'type', 'city', 'country', 'is_default']),
            ]);

            return $address;
        });
    }
}
