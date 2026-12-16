<?php

declare(strict_types=1);

namespace Afree\Org\Http;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Infrastructure\Team;
use Afree\Org\Infrastructure\TeamMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function store(
        Request $request,
        string $teamId,
        AuditTrail $audit,
        AccountAdministration $accounts,
        OrganizationContext $orgContext,
    ): JsonResponse {
        $team = Team::query()->findOrFail($teamId);
        $organizationId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'user_id' => [
                'required',
                'uuid',
                Rule::unique('org_team_members', 'user_id')
                    ->where('organization_id', $organizationId)
                    ->where('team_id', $team->id),
            ],
            'role' => ['sometimes', 'string', Rule::in(['lead', 'member', 'viewer'])],
        ]);

        $userId = (string) $input['user_id'];
        if (! $accounts->userExists($userId)) {
            throw ValidationException::withMessages([
                'user_id' => __('org::ui.accounts.user_missing'),
            ]);
        }

        $member = DB::transaction(static function () use ($team, $input, $userId, $audit): TeamMember {
            $member = TeamMember::query()->create([
                'team_id' => $team->id,
                'user_id' => $userId,
                'role' => $input['role'] ?? 'member',
            ]);
            $audit->record('org.team.member_added', 'org_team_member', $member->id, [
                'team_id' => $team->id,
                'user_id' => $userId,
            ]);

            return $member;
        });

        return new JsonResponse(['data' => $member->toApiArray()], 201);
    }

    public function destroy(string $teamId, string $memberId, AuditTrail $audit): JsonResponse
    {
        $team = Team::query()->findOrFail($teamId);
        $member = TeamMember::query()
            ->where('team_id', $team->id)
            ->whereKey($memberId)
            ->firstOrFail();

        DB::transaction(static function () use ($member, $team, $audit): void {
            $member->delete();
            $audit->record('org.team.member_removed', 'org_team_member', $member->id, [
                'team_id' => $team->id,
                'user_id' => $member->user_id,
            ]);
        });

        return new JsonResponse(null, 204);
    }
}
