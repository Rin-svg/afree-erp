<?php

declare(strict_types=1);

namespace Afree\Partners\Http;

use Afree\Partners\Application\AddContact;
use Afree\Partners\Application\PartnerGuard;
use Afree\Partners\Application\RemoveContact;
use Afree\Partners\Application\UpdateContact;
use Afree\Partners\Infrastructure\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class ContactController
{
    use MapsPartnerErrors;

    public function index(string $partner, PartnerGuard $guard): JsonResponse
    {
        $this->mapErrors(static fn () => $guard->assertExists($partner));

        $contacts = Contact::query()->where('partner_id', $partner)
            ->orderByDesc('is_primary')->orderBy('last_name')->get();

        return new JsonResponse([
            'data' => $contacts->map(static fn (Contact $contact): array => $contact->toApiArray())->all(),
        ]);
    }

    public function show(string $partner, string $contact, PartnerGuard $guard): JsonResponse
    {
        $this->mapErrors(static fn () => $guard->assertExists($partner));

        /** @var Contact $found */
        $found = Contact::query()->where('partner_id', $partner)->findOrFail($contact);

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function store(string $partner, Request $request, AddContact $addContact): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $contact = $this->mapErrors(static fn (): Contact => $addContact($partner, $input));

        return new JsonResponse(['data' => $contact->toApiArray()], 201);
    }

    public function update(string $partner, string $contact, Request $request, UpdateContact $updateContact): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
        $updated = $this->mapErrors(static fn (): Contact => $updateContact($partner, $contact, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroy(string $partner, string $contact, RemoveContact $removeContact): JsonResponse
    {
        $this->mapErrors(static fn () => $removeContact($partner, $contact));

        return new JsonResponse(null, 204);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'first_name' => [$presence, 'string', 'max:100'],
            'last_name' => [$presence, 'string', 'max:100'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
