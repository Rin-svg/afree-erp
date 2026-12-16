<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Team;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class TeamController
{
    public function index(Request $request): JsonResponse
    {
        $query = Team::query();
        $search = InputSanitizer::cleanText($request->string('q')->toString());

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $teams = $query->orderBy('code')->limit(100)->get();

        return new JsonResponse([
            'data' => $teams->map(static fn (Team $team): array => $team->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, AuditTrail $audit, OrganizationContext $orgContext, AccountAdministration $accounts): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_teams', 'code')->where('organization_id', $orgContext->require()),
            ],
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $orgContext->require())],
            'lead_user_id' => ['nullable', 'uuid'],
        ]);

        $this->assertLeadBelongsToOrganization($input, $accounts);
        $input = InputSanitizer::cleanArray($input, ['name']);

        $team = DB::transaction(static function () use ($input, $audit): Team {
            $team = Team::query()->create($input);
            $audit->record('org.team.created', 'org_team', $team->id, ['code' => $team->code]);

            return $team;
        });

        return new JsonResponse(['data' => $team->toApiArray()], 201);
    }

    public function update(Request $request, string $teamId, AuditTrail $audit, OrganizationContext $orgContext, AccountAdministration $accounts): JsonResponse
    {
        $team = Team::query()->findOrFail($teamId);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'department_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $orgContext->require())],
            'lead_user_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->assertLeadBelongsToOrganization($input, $accounts);
        $input = InputSanitizer::cleanArray($input, ['name']);

        DB::transaction(static function () use ($team, $input, $audit): void {
            $team->update($input);
            $audit->record('org.team.updated', 'org_team', $team->id, ['code' => $team->code]);
        });

        return new JsonResponse(['data' => $team->toApiArray()]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertLeadBelongsToOrganization(array $input, AccountAdministration $accounts): void
    {
        $leadId = $input['lead_user_id'] ?? null;

        if (is_string($leadId) && $leadId !== '' && ! $accounts->userExists($leadId)) {
            throw ValidationException::withMessages([
                'lead_user_id' => __('org::ui.accounts.user_missing'),
            ]);
        }
    }
}
