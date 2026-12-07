<?php

declare(strict_types=1);

namespace Afree\Partners\Application;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Database\ConnectionInterface;

final class UpdateContact
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly PartnerGuard $partners,
        private readonly AuditTrail $audit,
    ) {}

    /** @param array<string, mixed> $data validated input (partial) */
    public function __invoke(string $partnerId, string $contactId, array $data): Contact
    {
        return $this->database->transaction(function () use ($partnerId, $contactId, $data): Contact {
            $this->partners->assertActive($partnerId);

            /** @var Contact $contact */
            $contact = Contact::query()->where('partner_id', $partnerId)->findOrFail($contactId);
            $before = $contact->only(array_keys($data));

            // Only one primary contact per partner.
            if (($data['is_primary'] ?? false) === true) {
                Contact::query()->where('partner_id', $partnerId)->whereKeyNot($contact->id)->update(['is_primary' => false]);
            }

            $contact->fill($data)->save();

            $this->audit->record('partners.contact.updated', 'afreepartners_contact', $contact->id, [
                'before' => $before,
                'after' => $contact->only(array_keys($data)),
            ]);

            return $contact;
        });
    }
}
