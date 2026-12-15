<?php

declare(strict_types=1);

namespace Afree\Partners\Http;

use Afree\Partners\Application\ArchivePartner;
use Afree\Partners\Application\CreatePartner;
use Afree\Partners\Application\GetPartner;
use Afree\Partners\Application\ListPartners;
use Afree\Partners\Application\UpdatePartner;
use Afree\Partners\Domain\PartnerStatus;
use Afree\Partners\Infrastructure\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class PartnerController
{
    use MapsPartnerErrors;

    public function index(Request $request, ListPartners $listPartners): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(PartnerStatus::values())],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $filters = [
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ];

        if ($request->has('is_customer')) {
            $filters['is_customer'] = $request->boolean('is_customer');
        }

        if ($request->has('is_supplier')) {
            $filters['is_supplier'] = $request->boolean('is_supplier');
        }

        $page = $listPartners($filters);

        /** @var list<Partner> $partners */
        $partners = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (Partner $partner): array => $partner->toApiArray(), $partners),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, CreatePartner $createPartner): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: true));
        $partner = $this->mapErrors(static fn (): Partner => $createPartner($input));

        return new JsonResponse(['data' => $partner->toApiArray()], 201);
    }

    public function show(string $partner, GetPartner $getPartner): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Partner => $getPartner($partner));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function update(string $partner, Request $request, UpdatePartner $updatePartner): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate($this->rules(required: false));
        $updated = $this->mapErrors(static fn (): Partner => $updatePartner($partner, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function archive(string $partner, ArchivePartner $archivePartner): JsonResponse
    {
        $archived = $this->mapErrors(static fn (): Partner => $archivePartner($partner));

        return new JsonResponse(['data' => $archived->toApiArray()]);
    }

    /** @return array<string, list<string>> */
    private function rules(bool $required): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => $required
                ? ['required', 'string', 'max:255']
                : ['sometimes', 'required', 'string', 'max:255'],
            'is_customer' => ['sometimes', 'boolean'],
            'is_supplier' => ['sometimes', 'boolean'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tax_number' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }
}
