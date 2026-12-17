<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Hr\Contracts\Events\EmployeeUpdated;
use Afree\Org\OrgServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : profil complet, santé, famille, enfants, compte et organisation. */
final class HrEmployeeProfileTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    private string $acme;

    private string $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
        $this->acme = $this->createOrganization('Acme');
        $this->admin = $this->tokenFor($this->acme, self::ALL_PERMISSIONS);
    }

    public function test_profile_health_family_and_children_are_saved_through_the_api(): void
    {
        $events = EventPublisherFake::install($this->app);
        $id = $this->createEmployee($this->admin, [
            'birth_date' => '1992-04-12',
            'birth_place' => 'Douala',
            'gender' => 'female',
            'nationality' => 'Camerounaise',
            'address' => 'Rue 12',
            'city' => 'Douala',
            'country' => 'Cameroun',
            'marital_status' => 'married',
            'spouse_name' => 'Paul Fictif',
            'spouse_phone' => '0100000002',
            'blood_group' => 'O+',
            'allergies' => 'Pénicilline',
            'chronic_conditions' => 'Asthme',
            'disability' => 'Aucune',
            'medical_notes' => 'Suivi annuel',
            'emergency_contact_name' => 'Paul Fictif',
            'emergency_contact_phone' => '0100000002',
            'emergency_contact_relation' => 'Conjoint',
            'health_insurance_number' => 'ASS-2026-001',
            'last_medical_checkup_date' => '2026-01-10',
            'doctor_name' => 'Dr Fictif',
            'doctor_phone' => '0100000003',
            'children' => [
                ['first_name' => 'Lina', 'last_name' => 'Fictive', 'birth_date' => '2018-06-01', 'gender' => 'female', 'notes' => 'École primaire'],
            ],
        ]);

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$id}")
            ->assertOk()
            ->assertJsonPath('data.blood_group', 'O+')
            ->assertJsonPath('data.marital_status', 'married')
            ->assertJsonPath('data.spouse_name', 'Paul Fictif')
            ->assertJsonPath('data.allergies', 'Pénicilline')
            ->assertJsonPath('data.last_medical_checkup_date', '2026-01-10')
            ->assertJsonPath('data.children.0.first_name', 'Lina')
            ->assertJsonPath('data.children.0.gender', 'female');
        $this->api($this->admin)->patchJson("/api/v1/hr/employees/{$id}", [
            'allergies' => 'Arachides',
            'children' => [
                ['first_name' => 'Lina', 'last_name' => 'Fictive', 'birth_date' => '2018-06-01', 'gender' => 'female', 'notes' => 'École primaire'],
                ['first_name' => 'Joel', 'birth_date' => '2021-02-11', 'gender' => 'male'],
            ],
        ])->assertOk()
            ->assertJsonPath('data.allergies', 'Arachides')
            ->assertJsonCount(2, 'data.children');

        $events->assertPublished(EmployeeUpdated::class, static fn (EmployeeUpdated $event): bool => in_array('allergies', $event->changedFields, true)
            && in_array('children', $event->changedFields, true));

        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$id}/children", [
            'first_name' => 'Ada',
            'gender' => 'girl',
        ])->assertUnprocessable();

        $childId = (string) $this->api($this->admin)->postJson("/api/v1/hr/employees/{$id}/children", [
            'first_name' => 'Ada',
            'birth_date' => '2015-09-20',
            'gender' => 'female',
        ])->assertCreated()->json('data.id');

        $this->api($this->admin)->patchJson("/api/v1/hr/employees/{$id}/children/{$childId}", [
            'notes' => 'Aînée',
        ])->assertOk()->assertJsonPath('data.notes', 'Aînée');

        $this->api($this->admin)->deleteJson("/api/v1/hr/employees/{$id}/children/{$childId}")->assertNoContent();
        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$id}/children")->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_the_linked_account_shows_its_roles_and_details(): void
    {
        $this->forgetAuthentication();
        $colleague = $this->userIn($this->acme, ['hr.employee.read']);
        $this->forgetAuthentication();

        $id = $this->createEmployee($this->admin, ['user_id' => $colleague->id]);

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$id}")
            ->assertOk()
            ->assertJsonPath('data.user_id', $colleague->id)
            ->assertJsonPath('data.account.id', $colleague->id)
            ->assertJsonPath('data.account.email', $colleague->email)
            ->assertJsonPath('data.account.is_active', true);

        $reader = $this->userIn($this->acme, ['hr.employee.read']);
        $this->actingAs($reader)->get(route('hr.employees.show', ['employee' => $id]))
            ->assertOk()
            ->assertSee(__('hr::ui.show.tabs.account'))
            ->assertSee(__('hr::ui.show.health.title'))
            ->assertSee(__('hr::ui.show.family.title'));

        $this->actingAs($reader)->get(route('hr.employees.show', ['employee' => $id]))
            ->assertOk()
            ->assertSee($colleague->name)
            ->assertSee($colleague->email);
    }

    public function test_profile_tabs_and_children_can_be_managed_from_the_web_interface(): void
    {
        $this->forgetAuthentication();
        $this->actingAs($this->userIn($this->acme, self::ALL_PERMISSIONS));

        $id = $this->createEmployee($this->admin, [
            'blood_group' => 'A+',
            'marital_status' => 'married',
            'spouse_name' => 'Jean Fictif',
            'allergies' => 'Latex',
            'children' => [['first_name' => 'Mila', 'birth_date' => '2019-03-03', 'gender' => 'female']],
        ]);
        $this->forgetAuthentication();
        $adminUser = $this->userIn($this->acme, self::ALL_PERMISSIONS);
        $this->actingAs($adminUser);

        $this->get(route('hr.employees.show', ['employee' => $id, 'tab' => 'health']))
            ->assertOk()
            ->assertSee('A+')
            ->assertSee('Latex');
        $this->get(route('hr.employees.show', ['employee' => $id, 'tab' => 'family']))
            ->assertOk()
            ->assertSee('Jean Fictif')
            ->assertSee('Mila')
            ->assertSee(__('hr::ui.show.family.add_child'));

        $this->post(route('hr.employees.children.store', ['employee' => $id]), [
            'first_name' => 'Nora',
            'birth_date' => '2022-01-01',
            'gender' => 'female',
        ])->assertRedirect(route('hr.employees.show', ['employee' => $id, 'tab' => 'family']))
            ->assertSessionHas('status', __('hr::ui.messages.child_added'));
        $this->assertDatabaseHas('hr_employee_children', ['employee_id' => $id, 'first_name' => 'Nora']);

        $childId = (string) DB::table('hr_employee_children')->where('first_name', 'Nora')->value('id');
        $this->delete(route('hr.employees.children.destroy', ['employee' => $id, 'child' => $childId]))
            ->assertRedirect(route('hr.employees.show', ['employee' => $id, 'tab' => 'family']))
            ->assertSessionHas('status', __('hr::ui.messages.child_removed'));
        $this->assertDatabaseMissing('hr_employee_children', ['id' => $childId]);

        $this->patch(route('hr.employees.update', ['employee' => $id]), [
            'matricule' => 'EMP-UPD-1',
            'first_name' => 'Amina',
            'last_name' => 'Mise à jour',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdi',
            'blood_group' => 'AB-',
            'marital_status' => 'single',
            'allergies' => 'Pollen',
        ])->assertSessionHas('status', __('hr::ui.messages.employee_updated'));
        $this->assertDatabaseHas('hr_employees', [
            'id' => $id,
            'blood_group' => 'AB-',
            'marital_status' => 'single',
            'allergies' => 'Pollen',
        ]);
    }

    public function test_organization_departments_are_linked_when_the_org_module_is_active(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_org'])->assertSuccessful();
        $this->app->register(OrgServiceProvider::class);
        $this->forgetAuthentication();

        $owner = $this->userIn($this->acme, [...self::ALL_PERMISSIONS, 'org.department.manage', 'org.site.manage']);
        $token = $this->tokenOf($owner, [...self::ALL_PERMISSIONS, 'org.department.manage', 'org.site.manage']);
        $this->forgetAuthentication();
        $this->api($token)->postJson('/api/v1/org/sites', [
            'code' => 'DLA',
            'name' => 'Douala',
        ])->assertCreated();
        $siteId = (string) DB::table('org_sites')->where('code', 'DLA')->value('id');
        $this->api($token)->postJson('/api/v1/org/departments', [
            'code' => 'RH',
            'name' => 'Ressources humaines',
            'site_id' => $siteId,
        ])->assertCreated();
        $departmentId = (string) DB::table('org_departments')->where('code', 'RH')->value('id');

        $this->api($token)->postJson('/api/v1/hr/employees', [
            'matricule' => 'EMP-ORG-1',
            'first_name' => 'Awa',
            'last_name' => 'Org',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdi',
            'department_id' => '00000000-0000-4000-8000-000000000000',
        ])->assertUnprocessable();

        $employeeId = (string) $this->api($token)->postJson('/api/v1/hr/employees', [
            'matricule' => 'EMP-ORG-2',
            'first_name' => 'Awa',
            'last_name' => 'Org',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdi',
            'department_id' => $departmentId,
        ])->assertCreated()
            ->assertJsonPath('data.department_id', $departmentId)
            ->assertJsonPath('data.department_name', 'Ressources humaines')
            ->json('data.id');

        $this->forgetAuthentication();
        $this->actingAs($owner)->get(route('hr.employees.show', ['employee' => $employeeId]))
            ->assertOk()
            ->assertSee('Ressources humaines');
        $this->actingAs($owner)->get(route('hr.employees.create'))
            ->assertOk()
            ->assertSee('Ressources humaines');
    }
}
