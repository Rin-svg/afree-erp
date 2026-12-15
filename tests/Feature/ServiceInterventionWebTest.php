<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Identity\User;
use Afree\Partners\Infrastructure\Partner;
use Afree\Partners\PartnersServiceProvider;
use Afree\Service\Domain\InterventionStatus;
use Afree\Service\Infrastructure\Intervention;
use Afree\Service\Infrastructure\Material;
use Afree\Service\Infrastructure\WorkLog;
use Afree\Service\ServiceServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ServiceInterventionWebTest extends TestCase
{
    use RefreshDatabase;

    private const array ALL = [
        'service.intervention.read',
        'service.intervention.create',
        'service.intervention.update',
        'service.intervention.start',
        'service.intervention.complete',
        'service.intervention.cancel',
        'service.intervention.approve',
        'service.work_log.manage',
        'service.material.manage',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_partners'])->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_service'])->assertSuccessful();
        $this->app->register(PartnersServiceProvider::class);
        $this->app->register(ServiceServiceProvider::class);
    }

    public function test_intervention_workflow_records_work_material_and_customer_approval(): void
    {
        $organization = $this->createOrganization();
        $operator = $this->userIn($organization, self::ALL);
        $technician = $this->userIn($organization, []);
        $customerId = $this->createPartner($organization, true, false, 'Client Atelier');

        $this->actingAs($operator)->post(route('service.interventions.store'), [
            'partner_id' => $customerId,
            'title' => 'Installer le nouvel équipement',
            'description' => 'Préparer et installer la machine.',
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'technician_id' => $technician->id,
        ])->assertRedirect();

        $intervention = Intervention::query()->where('title', 'Installer le nouvel équipement')->firstOrFail();
        $this->assertSame(InterventionStatus::Planned, $intervention->status);
        $this->assertSame($customerId, $intervention->partner_id);
        $this->assertSame($technician->id, $intervention->technician_id);

        $this->post(route('service.interventions.start', ['intervention' => $intervention->id]))
            ->assertSessionHas('status', __('service::ui.messages.status_changed'));
        $this->assertSame(InterventionStatus::InProgress, $intervention->fresh()->status);

        $this->post(route('service.interventions.complete', ['intervention' => $intervention->id]), [
            'completion_summary' => 'Installation terminée.',
        ])->assertSessionHasErrors('completion_summary');
        $this->assertSame(InterventionStatus::InProgress, $intervention->fresh()->status);

        $this->post(route('service.interventions.work-logs.store', ['intervention' => $intervention->id]), [
            'description' => 'Installation et tests de fonctionnement.',
            'duration_minutes' => 90,
        ])->assertSessionHas('status', __('service::ui.messages.work_recorded'));

        $this->post(route('service.interventions.materials.store', ['intervention' => $intervention->id]), [
            'label' => 'Tuyau de raccordement',
            'quantity' => '1.250',
            'unit' => 'm',
        ])->assertSessionHas('status', __('service::ui.messages.material_recorded'));

        $this->assertDatabaseHas('afreeservice_work_log', [
            'intervention_id' => $intervention->id,
            'duration_minutes' => 90,
        ]);
        $this->assertDatabaseHas('afreeservice_material', [
            'intervention_id' => $intervention->id,
            'label' => 'Tuyau de raccordement',
            'quantity' => '1.250',
        ]);

        $this->post(route('service.interventions.complete', ['intervention' => $intervention->id]), [
            'completion_summary' => 'Installation vérifiée avec le client.',
        ])->assertSessionHas('status', __('service::ui.messages.status_changed'));

        $this->post(route('service.interventions.approve', ['intervention' => $intervention->id]), [
            'customer_approval_name' => 'Awa Ndiaye',
        ])->assertSessionHas('status', __('service::ui.messages.approved'));

        $this->assertSame(InterventionStatus::Completed, $intervention->fresh()->status);
        $this->assertSame('Awa Ndiaye', $intervention->fresh()->customer_approval_name);
        $this->assertNotNull($intervention->fresh()->customer_approved_at);
        $this->assertSame(1, WorkLog::query()->where('intervention_id', $intervention->id)->count());
        $this->assertSame(1, Material::query()->where('intervention_id', $intervention->id)->count());

        $this->get(route('service.interventions.show', ['intervention' => $intervention->id]))
            ->assertOk()
            ->assertSee('Installation vérifiée avec le client.')
            ->assertSee('Tuyau de raccordement')
            ->assertSee('Awa Ndiaye');
    }

    public function test_menu_and_intervention_routes_require_their_permissions(): void
    {
        $organization = $this->createOrganization();
        $withoutPermissions = $this->userIn($organization, []);
        $reader = $this->userIn($organization, ['service.intervention.read']);

        $this->actingAs($withoutPermissions)
            ->get(route('service.interventions.index'))
            ->assertForbidden();
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('/service/interventions', false);

        $this->actingAs($reader)
            ->get(route('service.interventions.index'))
            ->assertOk()
            ->assertSee(__('service::ui.index.heading'));
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/service/interventions', false)
            ->assertSee('M15 6v8m18-8v8M7 18h34', false);
        $this->get(route('service.interventions.create'))->assertForbidden();
    }

    public function test_partner_picker_exposes_only_active_customers_from_the_current_organization(): void
    {
        $organization = $this->createOrganization();
        $anotherOrganization = $this->createOrganization();
        $operator = $this->userIn($organization, self::ALL);
        $this->createPartner($organization, true, false, 'Client Réparable');
        $this->createPartner($organization, false, true, 'Fournisseur Matériel');
        $this->createPartner($anotherOrganization, true, false, 'Client Externe');

        $this->actingAs($operator)
            ->get(route('service.interventions.create'))
            ->assertOk()
            ->assertSee('Client Réparable')
            ->assertDontSee('Fournisseur Matériel')
            ->assertDontSee('Client Externe');
    }

    public function test_interventions_are_organization_scoped_and_foreign_technicians_are_rejected(): void
    {
        $organization = $this->createOrganization();
        $anotherOrganization = $this->createOrganization();
        $operator = $this->userIn($organization, self::ALL);
        $foreignTechnician = $this->userIn($anotherOrganization, []);
        $customerId = $this->createPartner($organization, true, false, 'Client Isolé');

        $this->actingAs($operator)->post(route('service.interventions.store'), [
            'partner_id' => $customerId,
            'title' => 'Dépannage',
            'technician_id' => $foreignTechnician->id,
        ])->assertSessionHasErrors('technician_id');

        $this->post(route('service.interventions.store'), [
            'partner_id' => $customerId,
            'title' => 'Dépannage',
        ])->assertRedirect();

        $intervention = Intervention::query()->where('title', 'Dépannage')->firstOrFail();
        $otherUser = $this->userIn($anotherOrganization, self::ALL);

        $this->actingAs($otherUser)
            ->get(route('service.interventions.show', ['intervention' => $intervention->id]))
            ->assertNotFound();
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Organisation '.$id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /** @param list<string> $permissions */
    private function userIn(string $organizationId, array $permissions): User
    {
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Technicien '.Str::random(5),
            'email' => Str::uuid().'@example.test',
            'password' => 'long-test-passphrase',
        ]);

        if ($permissions !== []) {
            $roles = $this->app->make(RoleManager::class);
            $roles->assign($user, $roles->createRole(
                $organizationId,
                'service_'.Str::lower(Str::random(8)),
                'Rôle interventions',
                $permissions,
            ));
        }

        return $user;
    }

    private function createPartner(
        string $organizationId,
        bool $isCustomer,
        bool $isSupplier,
        string $name,
    ): string {
        return $this->app->make(OrganizationContext::class)->runAs(
            $organizationId,
            static fn (): string => Partner::query()->create([
                'name' => $name,
                'is_customer' => $isCustomer,
                'is_supplier' => $isSupplier,
            ])->id,
        );
    }
}
