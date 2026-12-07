<?php

declare(strict_types=1);

namespace Afree\Partners\Http;

use Afree\Partners\Application\AddAddress;
use Afree\Partners\Application\PartnerGuard;
use Afree\Partners\Application\RemoveAddress;
use Afree\Partners\Application\UpdateAddress;
use Afree\Partners\Domain\AddressType;
use Afree\Partners\Infrastructure\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AddressController
{
    use MapsPartnerErrors;

    public function index(string $partner, Request $request, PartnerGuard $guard): JsonResponse
    {
        $this->mapErrors(static fn () => $guard->assertExists($partner));

        $query = Address::query()->where('partner_id', $partner);
        $type = $request->query('type');
        if (is_string($type) && in_array($type, AddressType::values(), true)) {
            $query->where('type', $type);
        }

        $addresses = $query->orderBy('type')->orderByDesc('is_default')->get();

        return new JsonResponse([
            'data' => $addresses->map(static fn (Address $address): array => $address->toApiArray())->all(),
        ]);
    }

    public function show(string $partner, string $address, PartnerGuard $guard): JsonResponse
    {
        $this->mapErrors(static fn () => $guard->assertExists($partner));

        /** @var Address $found */
        $found = Address::query()->where('partner_id', $partner)->findOrFail($address);

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function store(string $partner, Request $request, AddAddress $addAddress): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $address = $this->mapErrors(static fn (): Address => $addAddress($partner, $input));

        return new JsonResponse(['data' => $address->toApiArray()], 201);
    }

    public function update(string $partner, string $address, Request $request, UpdateAddress $updateAddress): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
        $updated = $this->mapErrors(static fn (): Address => $updateAddress($partner, $address, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function destroy(string $partner, string $address, RemoveAddress $removeAddress): JsonResponse
    {
        $this->mapErrors(static fn () => $removeAddress($partner, $address));

        return new JsonResponse(null, 204);
    }

    /** @return array<string, list<mixed>> */
    private function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'type' => [$presence, 'string', Rule::in(AddressType::values())],
            'line1' => [$presence, 'string', 'max:255'],
            'line2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => [$presence, 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'country' => [$presence, 'string', 'size:2', 'alpha'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
