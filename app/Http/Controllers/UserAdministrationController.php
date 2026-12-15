<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UserAdministrationController
{
    public function index(Request $request, OrganizationContext $organizations, Navigation $navigation): View
    {
        $actor = $this->user($request);
        $organizationId = $organizations->require();
        $users = User::query()->where('organization_id', $organizationId)->orderBy('name')->get();
        $roles = DB::table('base_roles')
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->get(['id', 'name', 'is_administrator']);
        $assignments = DB::table('base_user_roles')
            ->whereIn('user_id', $users->modelKeys())
            ->get(['user_id', 'role_id'])
            ->groupBy('user_id')
            ->map(static fn ($rows): array => $rows->pluck('role_id')->map(static fn ($id): string => (string) $id)->all());

        return view('admin.users', [
            'navigation' => $navigation->for($actor),
            'users' => $users,
            'roles' => $roles,
            'assignments' => $assignments,
        ]);
    }

    public function store(
        Request $request,
        OrganizationContext $organizations,
        RoleManager $roles,
        AuditTrail $audit,
    ): RedirectResponse {
        $organizationId = $organizations->require();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254', 'lowercase', Rule::unique('base_users', 'email')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role_ids' => ['required', 'array', 'min:1', 'max:50'],
            'role_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('base_roles', 'id')->where('organization_id', $organizationId),
            ],
        ]);

        DB::transaction(function () use ($validated, $organizationId, $roles, $audit): void {
            DB::table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()->create([
                'organization_id' => $organizationId,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            foreach ($validated['role_ids'] as $roleId) {
                $roles->assign($user, $roleId);
            }

            $audit->record('base.user.created', 'base_user', $user->id, ['after' => [
                'name' => $user->name,
                'email' => $user->email,
                'organization_id' => $organizationId,
            ]]);
        });

        return redirect()->route('admin.users')->with('status', 'Compte créé.');
    }

    public function update(
        Request $request,
        string $userId,
        OrganizationContext $organizations,
        RoleManager $roles,
        AuditTrail $audit,
    ): RedirectResponse {
        $actor = $this->user($request);
        $organizationId = $organizations->require();
        $user = User::query()
            ->where('organization_id', $organizationId)
            ->whereKey($userId)
            ->firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254', 'lowercase', Rule::unique('base_users', 'email')->ignore($user->id)],
            'is_active' => ['required', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1', 'max:50'],
            'role_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('base_roles', 'id')->where('organization_id', $organizationId),
            ],
        ]);
        $validated['is_active'] = filter_var($validated['is_active'], FILTER_VALIDATE_BOOL);

        DB::transaction(function () use ($validated, $user, $actor, $organizationId, $roles, $audit): void {
            DB::table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()
                ->where('organization_id', $organizationId)
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();
            $willRemainAdministrator = DB::table('base_roles')
                ->where('organization_id', $organizationId)
                ->whereIn('id', $validated['role_ids'])
                ->where('is_administrator', true)
                ->exists();
            $currentlyAdministrator = DB::table('base_user_roles as ur')
                ->join('base_roles as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', $user->id)
                ->where('r.is_administrator', true)
                ->exists();

            if ($user->id === $actor->id && (! $validated['is_active'] || ($currentlyAdministrator && ! $willRemainAdministrator))) {
                throw ValidationException::withMessages([
                    'role_ids' => 'Vous ne pouvez pas retirer votre propre accès administrateur ni désactiver votre compte.',
                ]);
            }

            if ($currentlyAdministrator && (! $validated['is_active'] || ! $willRemainAdministrator)
                && ! $this->hasOtherActiveAdministrator($user, $organizationId)) {
                throw ValidationException::withMessages([
                    'role_ids' => 'Conservez au moins un compte administrateur actif dans cette organisation.',
                ]);
            }

            $before = [
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
            ];
            $wasActive = $user->is_active;
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'is_active' => $validated['is_active'],
                'auth_version' => (int) $user->auth_version + ($wasActive !== $validated['is_active'] ? 1 : 0),
                'remember_token' => $wasActive && ! $validated['is_active'] ? Str::random(60) : $user->remember_token,
            ])->save();

            $currentRoleIds = DB::table('base_user_roles')
                ->where('user_id', $user->id)
                ->pluck('role_id')
                ->map(static fn ($id): string => (string) $id)
                ->all();
            $newRoleIds = array_values($validated['role_ids']);

            foreach (array_diff($currentRoleIds, $newRoleIds) as $roleId) {
                $roles->unassign($user, $roleId);
            }

            foreach (array_diff($newRoleIds, $currentRoleIds) as $roleId) {
                $roles->assign($user, $roleId);
            }

            if ($wasActive && ! $user->is_active) {
                $user->tokens()->delete();
            }

            $audit->record('base.user.updated', 'base_user', $user->id, [
                'before' => $before,
                'after' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'auth_version' => $user->auth_version,
                ],
            ]);
        });

        return redirect()->route('admin.users')->with('status', 'Compte mis à jour.');
    }

    public function resetMfa(
        Request $request,
        string $userId,
        OrganizationContext $organizations,
        AuditTrail $audit,
    ): RedirectResponse {
        $actor = $this->user($request);
        $organizationId = $organizations->require();
        if ($actor->id === $userId) {
            throw ValidationException::withMessages([
                'mfa' => 'Un administrateur ne peut pas réinitialiser son propre facteur.',
            ]);
        }

        DB::transaction(function () use ($userId, $organizationId, $audit): void {
            DB::table('base_organizations')->where('id', $organizationId)->lockForUpdate()->firstOrFail();
            $user = User::query()
                ->where('organization_id', $organizationId)
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->mfa_enabled_at === null) {
                throw ValidationException::withMessages(['mfa' => 'Aucun facteur MFA actif à réinitialiser.']);
            }

            $user->forceFill([
                'mfa_secret' => null,
                'mfa_enabled_at' => null,
                'mfa_last_counter' => null,
                'auth_version' => (int) $user->auth_version + 1,
                'remember_token' => Str::random(60),
            ])->save();
            $user->tokens()->delete();
            DB::table('base_user_recovery_codes')->where('user_id', $user->getKey())->delete();
            $audit->record('base.user.mfa_reset', 'base_user', (string) $user->getKey(), [
                'after' => ['mfa_enabled' => false],
            ]);
        });

        return redirect()->route('admin.users')->with('status', 'Facteur réinitialisé. Le compte devra le configurer à nouveau.');
    }

    private function hasOtherActiveAdministrator(User $user, string $organizationId): bool
    {
        return DB::table('base_user_roles as ur')
            ->join('base_roles as r', 'r.id', '=', 'ur.role_id')
            ->join('base_users as u', 'u.id', '=', 'ur.user_id')
            ->where('r.organization_id', $organizationId)
            ->where('r.is_administrator', true)
            ->where('u.is_active', true)
            ->where('u.id', '!=', $user->id)
            ->exists();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
