<?php

declare(strict_types=1);

namespace Afree\Org\Http\Web;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Identity\AccountAdministration;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Org\Http\Web\Concerns\HandlesOrgWeb;
use Afree\Org\Infrastructure\Department;
use Afree\Org\Infrastructure\Team;
use Afree\Org\Infrastructure\TeamMember;
use Afree\Org\Support\InputSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class TeamWebController
{
    use HandlesOrgWeb;

    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $search = is_string($validated['q'] ?? null) ? InputSanitizer::cleanText($validated['q']) : null;
        $query = Team::query();

        if ($search !== null && $search !== '') {
            $pattern = InputSanitizer::likePattern($search);
            $query->where(static function ($builder) use ($pattern): void {
                $builder->whereRaw("LOWER(code) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $teams = $query->orderBy('code')->limit(100)->get();

        /** @var view-string $view */
        $view = 'org::org.teams.index';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'teams' => $teams,
            'search' => $search,
        ]);
    }

    public function create(
        Request $request,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        /** @var view-string $view */
        $view = 'org::org.teams.create';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'team' => null,
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
            'users' => $accounts->listUsers(),
        ]);
    }

    public function store(
        Request $request,
        AuditTrail $audit,
        OrganizationContext $orgContext,
        AccountAdministration $accounts,
    ): RedirectResponse {
        $organizationId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'code' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('org_teams', 'code')->where('organization_id', $organizationId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $organizationId)],
            'lead_user_id' => ['nullable', 'uuid'],
        ]);

        $this->assertLeadBelongsToOrganization($input, $accounts);
        $input = InputSanitizer::cleanArray($input, ['name']);

        $team = DB::transaction(static function () use ($input, $audit): Team {
            $team = Team::query()->create($input);
            $audit->record('org.team.created', 'org_team', $team->id, ['code' => $team->code]);

            return $team;
        });

        return redirect()
            ->route('org.teams.show', ['team' => $team->id])
            ->with('status', __('org::ui.teams.created'));
    }

    public function show(
        Request $request,
        string $team,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        $found = Team::query()->findOrFail($team);
        $members = TeamMember::query()
            ->where('team_id', $found->id)
            ->orderBy('created_at')
            ->get();
        $users = $accounts->listUsers();
        $userNames = [];

        foreach ($users as $user) {
            $userNames[$user['id']] = $user['name'];
        }

        /** @var view-string $view */
        $view = 'org::org.teams.show';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'team' => $found,
            'members' => $members,
            'users' => $users,
            'userNames' => $userNames,
        ]);
    }

    public function edit(
        Request $request,
        string $team,
        Navigation $navigation,
        Authorizer $authorizer,
        AccountAdministration $accounts,
    ): View {
        $found = Team::query()->findOrFail($team);

        /** @var view-string $view */
        $view = 'org::org.teams.edit';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'team' => $found,
            'departments' => Department::query()->orderBy('code')->get(['id', 'code', 'name']),
            'users' => $accounts->listUsers(),
        ]);
    }

    public function update(
        Request $request,
        string $team,
        AuditTrail $audit,
        OrganizationContext $orgContext,
        AccountAdministration $accounts,
    ): RedirectResponse {
        $found = Team::query()->findOrFail($team);
        $organizationId = $orgContext->require();

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'department_id' => ['nullable', 'uuid', Rule::exists('org_departments', 'id')->where('organization_id', $organizationId)],
            'lead_user_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->assertLeadBelongsToOrganization($input, $accounts);
        $input = InputSanitizer::cleanArray($input, ['name']);

        DB::transaction(static function () use ($found, $input, $audit): void {
            $found->update($input);
            $audit->record('org.team.updated', 'org_team', $found->id, ['code' => $found->code]);
        });

        return redirect()
            ->route('org.teams.show', ['team' => $found->id])
            ->with('status', __('org::ui.teams.updated'));
    }

    public function addMember(
        Request $request,
        string $team,
        AuditTrail $audit,
        AccountAdministration $accounts,
    ): RedirectResponse {
        $found = Team::query()->findOrFail($team);

        /** @var array<string, mixed> $input */
        $input = $request->validate([
            'user_id' => [
                'required',
                'uuid',
                Rule::unique('org_team_members', 'user_id')->where('team_id', $found->id),
            ],
            'role' => ['sometimes', 'nullable', 'string', Rule::in(['member', 'lead'])],
        ]);

        $userId = (string) $input['user_id'];
        if (! $accounts->userExists($userId)) {
            throw ValidationException::withMessages([
                'user_id' => __('org::ui.accounts.user_missing'),
            ]);
        }

        DB::transaction(static function () use ($found, $input, $userId, $audit): void {
            $member = TeamMember::query()->create([
                'team_id' => $found->id,
                'user_id' => $userId,
                'role' => is_string($input['role'] ?? null) && $input['role'] !== '' ? $input['role'] : 'member',
            ]);
            $audit->record('org.team.member_added', 'org_team_member', $member->id, [
                'team_id' => $found->id,
                'user_id' => $userId,
            ]);
        });

        return redirect()
            ->route('org.teams.show', ['team' => $found->id])
            ->with('status', __('org::ui.teams.member_added'));
    }

    public function removeMember(string $team, string $member, AuditTrail $audit): RedirectResponse
    {
        $found = Team::query()->findOrFail($team);
        $teamMember = TeamMember::query()
            ->where('team_id', $found->id)
            ->whereKey($member)
            ->firstOrFail();

        DB::transaction(static function () use ($teamMember, $found, $audit): void {
            $teamMember->delete();
            $audit->record('org.team.member_removed', 'org_team_member', $teamMember->id, [
                'team_id' => $found->id,
                'user_id' => $teamMember->user_id,
            ]);
        });

        return redirect()
            ->route('org.teams.show', ['team' => $found->id])
            ->with('status', __('org::ui.teams.member_removed'));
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
