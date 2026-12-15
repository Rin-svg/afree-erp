<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hr;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Hr\HrServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Outils communs aux tests du module 9 (afree_hr).
 * Les employés et les congés créés ici sont des données fictives.
 */
trait InteractsWithHr
{
    public const array ALL_PERMISSIONS = [
        'hr.employee.read', 'hr.employee.create', 'hr.employee.update', 'hr.employee.terminate',
        'hr.leave.read', 'hr.leave.request', 'hr.leave.approve', 'hr.leave_type.manage',
        'hr.attendance.read', 'hr.attendance.manage',
    ];

    private function activateHr(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_hr'])->assertSuccessful();
        $this->app->register(HrServiceProvider::class);
    }

    private function createOrganization(string $name = 'Organisation fictive'): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function userIn(string $organization, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organization,
            'name' => 'Utilisateur fictif',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organization, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        $this->forgetAuthentication();

        return $user;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organization, array $permissions): string
    {
        return $this->tokenOf($this->userIn($organization, $permissions), $permissions);
    }

    /** @param list<string> $permissions */
    private function tokenOf(User $user, array $permissions): string
    {
        return $user->createToken('test', $permissions === [] ? ['*'] : $permissions)->plainTextToken;
    }

    /** Requête avec ce jeton, en oubliant l'utilisateur de la requête précédente. */
    private function api(string $token): static
    {
        $this->forgetAuthentication();

        return $this->withToken($token);
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    /** @param array<string, mixed> $overrides */
    private function createEmployee(string $token, array $overrides = []): string
    {
        $id = (string) $this->api($token)->postJson('/api/v1/hr/employees', [
            'matricule' => 'EMP-'.Str::upper(Str::random(5)),
            'first_name' => 'Amina',
            'last_name' => 'Fictive',
            'job_title' => 'Comptable',
            'department' => 'Finance',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdi',
            ...$overrides,
        ])->assertCreated()->json('data.id');

        return $id;
    }

    private function createLeaveType(string $token, string $code, ?int $allowance): string
    {
        $id = (string) $this->api($token)->postJson('/api/v1/hr/leave-types', [
            'code' => $code,
            'name' => ucfirst($code),
            'annual_allowance' => $allowance,
        ])->assertCreated()->json('data.id');

        return $id;
    }
}
