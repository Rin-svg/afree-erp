<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Team;
use Afree\Org\Infrastructure\TeamMember;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class TeamMemberController
{
    public function index(string $teamId): JsonResponse
    {
        Team::query()->findOrFail($teamId);

        $members = TeamMember::query()
            ->where('team_id', $teamId)
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        return new JsonResponse([
            'data' => $members->map(static fn (TeamMember $member): array => $member->toApiArray())->all(),
        ]);
    }

    public function store(Request $request, string $teamId, AuditTrail $audit, OrganizationContext $orgContext): JsonResponse
    {
        $team = Team::query()->findOrFail($teamId);

        /** @var array{user_id: string, role?: string} $input */
        $input = $request->validate([
            'user_id' => [
                'required',
                'uuid',
                Rule::unique('org_team_members', 'user_id')
                    ->where('organization_id', $orgContext->require())
                    ->where('team_id', $team->id),
            ],
            'role' => ['sometimes', 'string', 'in:lead,member,viewer'],
        ]);

        $member = DB::transaction(static function () use ($team, $input, $audit): TeamMember {
            $member = TeamMember::query()->create([
                'team_id' => $team->id,
                'user_id' => $input['user_id'],
                'role' => InputSanitizer::cleanText($input['role'] ?? 'member') ?? 'member',
            ]);
            $audit->record('org.team.member_added', 'org_team_member', $member->id, [
                'team_id' => $team->id,
                'user_id' => $member->user_id,
            ]);

            return $member;
        });

        return new JsonResponse(['data' => $member->toApiArray()], 201);
    }

    public function destroy(string $teamId, string $memberId, AuditTrail $audit): JsonResponse
    {
        Team::query()->findOrFail($teamId);
        $member = TeamMember::query()->where('team_id', $teamId)->findOrFail($memberId);

        DB::transaction(static function () use ($member, $audit): void {
            $memberIdValue = $member->id;
            $member->delete();
            $audit->record('org.team.member_removed', 'org_team_member', $memberIdValue, []);
        });

        return new JsonResponse(null, 204);
    }
}
