<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Identity\User;
use Afree\Crm\CrmServiceProvider;
use Afree\Partners\PartnersServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Shared set-up of the afree_crm tests: organizations, users with roles,
 * API tokens, and partners written straight into the partners' table, as the
 * afree_partners module would have done.
 */
trait CrmTestHelpers
{
    /** Every permission of the CRM module. */
    private const array CRM_ALL = [
        'crm.lead.read', 'crm.lead.create', 'crm.lead.update', 'crm.lead.convert',
        'crm.opportunity.read', 'crm.opportunity.create', 'crm.opportunity.update', 'crm.opportunity.close',
        'crm.activity.read', 'crm.activity.manage',
    ];

    private function activateCrm(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_crm'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(CrmServiceProvider::class);
    }

    private function createOrganization(string $name = 'Acme'): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function userIn(string $organizationId, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Test User',
            'email' => 'user.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'a-long-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole($organizationId, 'role_'.Str::lower(Str::random(6)), 'Rôle', $permissions));
        }

        return $user;
    }

    /** @param list<string> $permissions */
    private function tokenFor(string $organizationId, array $permissions): string
    {
        $user = $this->userIn($organizationId, $permissions);
        $this->forgetAuthentication();

        return $user->createToken('test', $permissions)->plainTextToken;
    }

    private function forgetAuthentication(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
    }

    private function createPartner(string $organizationId, string $name = 'Société Ndiaye SARL', bool $customer = true, string $status = 'active'): string
    {
        $id = (string) Str::uuid();
        DB::table('afreepartners_partner')->insert([
            'id' => $id,
            'organization_id' => $organizationId,
            'name' => $name,
            'is_customer' => $customer,
            'is_supplier' => ! $customer,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }
}
