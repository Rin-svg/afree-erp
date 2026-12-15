<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Partners\Contracts\Events\PartnerCreated;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Infrastructure\Partner;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates an active partner. The row, the outbox event and the audit entry
 * live in one transaction: either all three commit, or none of them.
 */
final class CreatePartner
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly EventPublisher $events,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(array $data): Partner
    {
        return $this->database->transaction(function () use ($data): Partner {
            $isCustomer = (bool) ($data['is_customer'] ?? false);
            $isSupplier = (bool) ($data['is_supplier'] ?? false);

            if (! $isCustomer && ! $isSupplier) {
                throw PartnerInvalid::missingRole();
            }

            $name = trim((string) $data['name']);

            if ($name === '') {
                throw PartnerInvalid::emptyName();
            }

            $partner = Partner::query()->create([
                'name' => $name,
                'is_customer' => $isCustomer,
                'is_supplier' => $isSupplier,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'tax_number' => $data['tax_number'] ?? null,
                'status' => PartnerStatus::Active->value,
            ]);

            $this->events->publish(new PartnerCreated(
                $partner->id,
                $partner->name,
                $partner->is_customer,
                $partner->is_supplier,
            ));

            $this->audit->record('partners.partner.created', 'afreepartners_partner', $partner->id, [
                'after' => $partner->only(['name', 'is_customer', 'is_supplier', 'email', 'phone', 'tax_number', 'status']),
            ]);

            return $partner;
        });
    }
}
