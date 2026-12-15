<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Partners\Contracts\Events\PartnerUpdated;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerNotFound;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Infrastructure\Partner;
use Illuminate\Database\ConnectionInterface;

/**
 * Updates the editable fields of a partner. An archived partner is read-only.
 * The partner must still be customer and/or supplier after the change.
 */
final class UpdatePartner
{
    private const array EDITABLE = ['name', 'is_customer', 'is_supplier', 'email', 'phone', 'tax_number'];

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $partnerId, array $data): Partner
    {
        return $this->database->transaction(function () use ($partnerId, $data): Partner {
            /** @var Partner|null $partner */
            $partner = Partner::query()->find($partnerId);

            if ($partner === null) {
                throw PartnerNotFound::withId($partnerId);
            }

            if ($partner->status === PartnerStatus::Archived->value) {
                throw PartnerArchived::withId($partnerId);
            }

            $changes = array_intersect_key($data, array_flip(self::EDITABLE));

            if (array_key_exists('name', $changes)) {
                $changes['name'] = trim((string) $changes['name']);

                if ($changes['name'] === '') {
                    throw PartnerInvalid::emptyName();
                }
            }

            $before = $partner->only(array_keys($changes));

            $partner->fill($changes);

            if (! $partner->is_customer && ! $partner->is_supplier) {
                throw PartnerInvalid::missingRole();
            }

            $partner->save();

            $this->events->publish(new PartnerUpdated($partner->id, $partner->name, $partner->status));

            $this->audit->record('partners.partner.updated', 'afreepartners_partner', $partner->id, [
                'before' => $before,
                'after' => $partner->only(array_keys($changes)),
            ]);

            return $partner;
        });
    }
}
