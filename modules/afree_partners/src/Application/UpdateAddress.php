<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Address;
use Illuminate\Database\ConnectionInterface;

final class UpdateAddress
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $partnerId, string $addressId, array $data): Address
    {
        return $this->database->transaction(function () use ($partnerId, $addressId, $data): Address {
            $this->partners->assertActive($partnerId);

            /** @var Address $address */
            $address = Address::query()->where('partner_id', $partnerId)->findOrFail($addressId);
            $before = $address->only(array_keys($data));

            if (isset($data['country'])) {
                $data['country'] = strtoupper((string) $data['country']);
            }

            $address->fill($data);

            // One default address per type, after a possible change of type.
            if ($address->is_default && ($address->isDirty('is_default') || $address->isDirty('type'))) {
                Address::query()->where('partner_id', $partnerId)->where('type', $address->type)
                    ->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->save();

            $this->audit->record('partners.address.updated', 'afreepartners_address', $address->id, [
                'before' => $before,
                'after' => $address->only(array_keys($data)),
            ]);

            return $address;
        });
    }
}
