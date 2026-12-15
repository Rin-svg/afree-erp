<?php

declare(strict_types=1);

namespace Afree\Crm\Http;

use Afree\Crm\Application\ConvertLead;
use Afree\Crm\Application\CreateLead;
use Afree\Crm\Application\DisqualifyLead;
use Afree\Crm\Application\GetLead;
use Afree\Crm\Application\ListLeads;
use Afree\Crm\Application\UpdateLead;
use Afree\Crm\Domain\LeadSource;
use Afree\Crm\Domain\LeadStatus;
use Afree\Crm\Infrastructure\Lead;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class LeadController
{
    use MapsCrmErrors;

    public function index(Request $request, ListLeads $listLeads): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(LeadStatus::values())],
            'source' => ['sometimes', 'string', Rule::in(LeadSource::values())],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listLeads([
            'status' => is_string($input['status'] ?? null) ? $input['status'] : null,
            'source' => is_string($input['source'] ?? null) ? $input['source'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        /** @var list<Lead> $leads */
        $leads = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (Lead $lead): array => $lead->toApiArray(), $leads),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreateLead $createLead): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::lead(required: true));
        $lead = $this->mapErrors(static fn (): Lead => $createLead($input));

        return new JsonResponse(['data' => $lead->toApiArray()], 201);
    }

    public function show(string $lead, GetLead $getLead): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Lead => $getLead($lead));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function update(string $lead, Request $request, UpdateLead $updateLead): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::lead(required: false));
        $updated = $this->mapErrors(static fn (): Lead => $updateLead($lead, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function convert(string $lead, Request $request, ConvertLead $convertLead): JsonResponse
    {
        /** @var array{partner_id: string, opportunity?: array<string, mixed>|null} $input */
        $input = $request->validate(CrmRules::conversion());

        /** @var array{lead: Lead, opportunity: Opportunity|null} $result */
        $result = $this->mapErrors(static fn (): array => $convertLead($lead, $input['partner_id'], $input['opportunity'] ?? null));

        return new JsonResponse(['data' => [
            'lead' => $result['lead']->toApiArray(),
            'opportunity' => $result['opportunity']?->toApiArray(),
        ]]);
    }

    public function disqualify(string $lead, Request $request, DisqualifyLead $disqualifyLead): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $disqualified = $this->mapErrors(static fn (): Lead => $disqualifyLead($lead, $input['reason']));

        return new JsonResponse(['data' => $disqualified->toApiArray()]);
    }
}
