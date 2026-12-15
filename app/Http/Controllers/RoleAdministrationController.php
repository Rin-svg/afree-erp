<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class RoleAdministrationController
{
    public function index(Request $request, OrganizationContext $organizations, Navigation $navigation): View
    {
        $organizationId = $organizations->require();
        $actor = $this->user($request);
        $roles = DB::table('base_roles')
            ->where('organization_id', $organizationId)
            ->orderBy('name')
            ->get();
        $permissions = DB::table('base_permissions')->orderBy('code')->get(['code', 'label', 'module_id']);
        $grants = DB::table('base_role_permissions')
            ->whereIn('role_id', $roles->pluck('id'))
            ->get(['role_id', 'permission_code'])
            ->groupBy('role_id')
            ->map(static fn ($rows): array => $rows->pluck('permission_code')->map(static fn ($code): string => (string) $code)->all());

        return view('admin.roles', [
            'navigation' => $navigation->for($actor),
            'roles' => $roles,
            'permissions' => $permissions,
            'grants' => $grants,
        ]);
    }

    public function store(
        Request $request,
        OrganizationContext $organizations,
        RoleManager $roles,
    ): RedirectResponse {
        $organizationId = $organizations->require();
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'regex:/^[a-z][a-z0-9_]{1,63}$/',
                Rule::unique('base_roles', 'code')->where('organization_id', $organizationId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'permissions' => ['nullable', 'array', 'max:200'],
            'permissions.*' => ['required', 'string', 'distinct', 'exists:base_permissions,code'],
        ]);

        DB::transaction(fn (): string => $roles->createRole(
            $organizationId,
            $validated['code'],
            $validated['name'],
            array_values($validated['permissions'] ?? []),
        ));

        return redirect()->route('admin.roles')->with('status', __('ui.status.role_created'));
    }

    public function update(
        Request $request,
        string $roleId,
        OrganizationContext $organizations,
        RoleManager $roles,
    ): RedirectResponse {
        $organizationId = $organizations->require();
        $role = DB::table('base_roles')
            ->where('organization_id', $organizationId)
            ->where('id', $roleId)
            ->first();

        abort_if($role === null || $role->is_administrator, 404);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array', 'max:200'],
            'permissions.*' => ['required', 'string', 'distinct', 'exists:base_permissions,code'],
        ]);
        $current = DB::table('base_role_permissions')
            ->where('role_id', $roleId)
            ->pluck('permission_code')
            ->map(static fn ($code): string => (string) $code)
            ->all();
        $requested = array_values($validated['permissions'] ?? []);

        DB::transaction(function () use ($roles, $roleId, $current, $requested): void {
            $removed = array_values(array_diff($current, $requested));
            $granted = array_values(array_diff($requested, $current));
            if ($removed !== []) {
                $roles->revoke($roleId, ...$removed);
            }
            if ($granted !== []) {
                $roles->grant($roleId, ...$granted);
            }
        });

        return redirect()->route('admin.roles')->with('status', __('ui.status.permissions_updated'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
