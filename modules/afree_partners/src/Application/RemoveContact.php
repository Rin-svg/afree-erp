<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Database\ConnectionInterface;

/**
 * Removes a contact. If it was the primary one, the oldest remaining contact
 * becomes primary so the partner always keeps one.
 */
final class RemoveContact
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $partnerId, string $contactId): void
    {
        $this->database->transaction(function () use ($partnerId, $contactId): void {
            $this->partners->assertActive($partnerId);

            /** @var Contact $contact */
            $contact = Contact::query()->where('partner_id', $partnerId)->findOrFail($contactId);
            $wasPrimary = $contact->is_primary;
            $snapshot = $contact->only(['partner_id', 'first_name', 'last_name']);
            $contact->delete();

            if ($wasPrimary) {
                Contact::query()->where('partner_id', $partnerId)->oldest()->first()?->update(['is_primary' => true]);
            }

            $this->audit->record('partners.contact.removed', 'afreepartners_contact', $contactId, ['before' => $snapshot]);
        });
    }
}
