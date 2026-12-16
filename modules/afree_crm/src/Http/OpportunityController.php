<?php

declare(strict_types=1);

namespace Afree\Crm\Http;

use Afree\Crm\Application\CreateOpportunity;
use Afree\Crm\Application\GetOpportunity;
use Afree\Crm\Application\GetPipeline;
use Afree\Crm\Application\ListOpportunities;
use Afree\Crm\Application\LoseOpportunity;
use Afree\Crm\Application\MoveOpportunityStage;
use Afree\Crm\Application\UpdateOpportunity;
use Afree\Crm\Application\WinOpportunity;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Infrastructure\Opportunity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Thin controller: validation and HTTP mapping only, the rules live in the
 * use cases.
 */
final class OpportunityController
{
    use MapsCrmErrors;

    public function pipeline(GetPipeline $getPipeline): JsonResponse
    {
        return new JsonResponse(['data' => $getPipeline()]);
    }

    public function index(Request $request, ListOpportunities $listOpportunities): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'stage' => ['sometimes', 'string', Rule::in(OpportunityStage::values())],
            'partner_id' => ['sometimes', 'uuid'],
            'lead_id' => ['sometimes', 'uuid'],
            'q' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $listOpportunities([
            'stage' => is_string($input['stage'] ?? null) ? $input['stage'] : null,
            'open' => $request->has('open') ? $request->boolean('open') : null,
            'partner_id' => is_string($input['partner_id'] ?? null) ? $input['partner_id'] : null,
            'lead_id' => is_string($input['lead_id'] ?? null) ? $input['lead_id'] : null,
            'q' => is_string($input['q'] ?? null) ? $input['q'] : null,
            'per_page' => is_numeric($input['per_page'] ?? null) ? (int) $input['per_page'] : null,
        ]);

        /** @var list<Opportunity> $opportunities */
        $opportunities = $page->items();

        return new JsonResponse([
            'data' => array_map(static fn (Opportunity $opportunity): array => $opportunity->toApiArray(), $opportunities),
            'meta' => $this->pageMeta($page),
        ]);
    }

    public function store(Request $request, CreateOpportunity $createOpportunity): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate(CrmRules::opportunity(required: true));
        $opportunity = $this->mapErrors(static fn (): Opportunity => $createOpportunity($input));

        return new JsonResponse(['data' => $opportunity->toApiArray()], 201);
    }

    public function show(string $opportunity, GetOpportunity $getOpportunity): JsonResponse
    {
        $found = $this->mapErrors(static fn (): Opportunity => $getOpportunity($opportunity));

        return new JsonResponse(['data' => $found->toApiArray()]);
    }

    public function update(string $opportunity, Request $request, UpdateOpportunity $updateOpportunity): JsonResponse
    {
        $rules = CrmRules::opportunity(required: false);
        unset($rules['lead_id'], $rules['stage']);

        /** @var array<string, mixed> $input */
        $input = $request->validate($rules);
        $updated = $this->mapErrors(static fn (): Opportunity => $updateOpportunity($opportunity, $input));

        return new JsonResponse(['data' => $updated->toApiArray()]);
    }

    public function stage(string $opportunity, Request $request, MoveOpportunityStage $moveStage): JsonResponse
    {
        /** @var array{stage: string, probability?: int|string|null} $input */
        $input = $request->validate([
            'stage' => ['required', 'string', Rule::in(OpportunityStage::openValues())],
            'probability' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
        ]);
        $probability = isset($input['probability']) ? (int) $input['probability'] : null;
        $moved = $this->mapErrors(static fn (): Opportunity => $moveStage($opportunity, $input['stage'], $probability));

        return new JsonResponse(['data' => $moved->toApiArray()]);
    }

    public function win(string $opportunity, Request $request, WinOpportunity $winOpportunity): JsonResponse
    {
        /** @var array{partner_id?: string|null} $input */
        $input = $request->validate(['partner_id' => ['sometimes', 'nullable', 'uuid']]);
        $won = $this->mapErrors(static fn (): Opportunity => $winOpportunity($opportunity, $input['partner_id'] ?? null));

        return new JsonResponse(['data' => $won->toApiArray()]);
    }

    public function lose(string $opportunity, Request $request, LoseOpportunity $loseOpportunity): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $lost = $this->mapErrors(static fn (): Opportunity => $loseOpportunity($opportunity, $input['reason']));

        return new JsonResponse(['data' => $lost->toApiArray()]);
    }
}
