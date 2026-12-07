<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Database\ConnectionInterface;

/**
 * Adds a contact to an active partner. The first contact becomes the primary
 * one; a new primary contact replaces the previous one.
 */
final class AddContact
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function __invoke(string $partnerId, array $data): Contact
    {
        return $this->database->transaction(function () use ($partnerId, $data): Contact {
            $this->partners->assertActive($partnerId);

            $isFirst = ! Contact::query()->where('partner_id', $partnerId)->exists();
            $isPrimary = $isFirst || (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                Contact::query()->where('partner_id', $partnerId)->update(['is_primary' => false]);
            }

            $contact = Contact::query()->create([...$data, 'partner_id' => $partnerId, 'is_primary' => $isPrimary]);

            $this->audit->record('partners.contact.added', 'afreepartners_contact', $contact->id, [
                'after' => $contact->only(['partner_id', 'first_name', 'last_name', 'is_primary']),
            ]);

            return $contact;
        });
    }
}
