<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Hr\Contracts\Events\EmployeeCreated;
use Afree\Hr\Contracts\Events\EmployeeTerminated;
use Afree\Hr\Contracts\Events\EmployeeUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : dossiers des employés. Données fictives. */
final class HrEmployeesApiTest extends TestCase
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

    public function test_an_employee_is_created_read_updated_and_terminated(): void
    {
        $events = EventPublisherFake::install($this->app);

        $id = $this->createEmployee($this->admin, ['matricule' => 'emp-001', 'department' => 'Ventes']);

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$id}")
            ->assertOk()
            ->assertJsonPath('data.matricule', 'EMP-001')
            ->assertJsonPath('data.hire_date', '2026-01-05')
            ->assertJsonPath('data.status', 'active');
        $events->assertPublished(EmployeeCreated::class, static fn (EmployeeCreated $event): bool => $event->employeeId === $id
            && $event->payload()['department'] === 'Ventes'
            && $event->payload()['hired_on'] === '2026-01-05');

        $this->api($this->admin)->patchJson("/api/v1/hr/employees/{$id}", ['job_title' => 'Chef comptable'])
            ->assertOk()
            ->assertJsonPath('data.job_title', 'Chef comptable');
        $events->assertPublished(EmployeeUpdated::class, static fn (EmployeeUpdated $event): bool => $event->changedFields === ['job_title']);

        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$id}/terminate", ['termination_date' => '2026-11-30', 'reason' => 'Démission'])
            ->assertOk()
            ->assertJsonPath('data.status', 'terminated')
            ->assertJsonPath('data.termination_date', '2026-11-30');
        $events->assertPublished(EmployeeTerminated::class, static fn (EmployeeTerminated $event): bool => $event->terminatedOn === '2026-11-30');

        $this->api($this->admin)->patchJson("/api/v1/hr/employees/{$id}", ['job_title' => 'Autre'])->assertConflict();
        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$id}/terminate", ['termination_date' => '2026-12-01'])->assertConflict();

        foreach (['hr.employee.created', 'hr.employee.updated', 'hr.employee.terminated'] as $action) {
            $this->assertDatabaseHas('base_audit_log', ['action' => $action, 'organization_id' => $this->acme]);
        }
    }

    public function test_an_update_without_change_publishes_nothing(): void
    {
        $id = $this->createEmployee($this->admin, ['job_title' => 'Comptable']);
        $events = EventPublisherFake::install($this->app);

        $this->api($this->admin)->patchJson("/api/v1/hr/employees/{$id}", ['job_title' => 'Comptable'])->assertOk();

        $events->assertNothingPublished();
    }

    public function test_the_matricule_is_unique_inside_an_organization_only(): void
    {
        $this->createEmployee($this->admin, ['matricule' => 'EMP-001']);

        $this->api($this->admin)->postJson('/api/v1/hr/employees', $this->payload(['matricule' => 'emp-001']))->assertUnprocessable();

        $globex = $this->tokenFor($this->createOrganization('Globex'), self::ALL_PERMISSIONS);
        $this->createEmployee($globex, ['matricule' => 'EMP-001']);
    }

    public function test_invalid_data_is_refused(): void
    {
        $this->api($this->admin)->postJson('/api/v1/hr/employees', ['first_name' => 'Sans nom'])->assertUnprocessable();
        $this->api($this->admin)->postJson('/api/v1/hr/employees', $this->payload(['contract_type' => 'esclave']))->assertUnprocessable();
        $this->api($this->admin)->postJson('/api/v1/hr/employees', $this->payload(['hire_date' => '05/01/2026']))->assertUnprocessable();

        $id = $this->createEmployee($this->admin);
        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$id}/terminate", ['termination_date' => '2025-12-31'])->assertUnprocessable();
    }

    public function test_the_linked_account_must_belong_to_the_same_organization(): void
    {
        $stranger = $this->userIn($this->createOrganization('Globex'), []);
        $colleague = $this->userIn($this->acme, []);

        $this->api($this->admin)->postJson('/api/v1/hr/employees', $this->payload(['user_id' => $stranger->id]))->assertUnprocessable();
        $this->api($this->admin)->postJson('/api/v1/hr/employees', $this->payload(['user_id' => $colleague->id]))
            ->assertCreated()
            ->assertJsonPath('data.user_id', $colleague->id);
    }

    public function test_employees_are_listed_searched_and_filtered(): void
    {
        $this->createEmployee($this->admin, ['first_name' => 'Paul', 'last_name' => 'Zola', 'matricule' => 'EMP-003']);
        $this->createEmployee($this->admin, ['first_name' => 'Awa', 'last_name' => 'Bella', 'matricule' => 'EMP-002']);
        $leaving = $this->createEmployee($this->admin, ['first_name' => 'Jean', 'last_name' => 'Atangana', 'matricule' => 'EMP-001']);
        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$leaving}/terminate", ['termination_date' => '2026-06-30'])->assertOk();

        $all = $this->api($this->admin)->getJson('/api/v1/hr/employees')->assertOk();
        $this->assertSame(['Atangana', 'Bella', 'Zola'], array_column((array) $all->json('data'), 'last_name'));
        $all->assertJsonPath('meta.total', 3);

        $this->api($this->admin)->getJson('/api/v1/hr/employees?q=zol')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.first_name', 'Paul');
        $this->api($this->admin)->getJson('/api/v1/hr/employees?q=emp-002')->assertJsonPath('data.0.last_name', 'Bella');
        $this->api($this->admin)->getJson('/api/v1/hr/employees?status=active')->assertJsonPath('meta.total', 2);
    }

    public function test_employees_of_another_organization_are_invisible(): void
    {
        $id = $this->createEmployee($this->admin);
        $globex = $this->tokenFor($this->createOrganization('Globex'), self::ALL_PERMISSIONS);

        $this->api($globex)->getJson("/api/v1/hr/employees/{$id}")->assertNotFound();
        $this->api($globex)->patchJson("/api/v1/hr/employees/{$id}", ['job_title' => 'Pirate'])->assertNotFound();
        $this->api($globex)->getJson('/api/v1/hr/employees')->assertJsonPath('meta.total', 0);
    }

    public function test_requests_without_token_or_permission_are_refused(): void
    {
        $this->getJson('/api/v1/hr/employees')->assertUnauthorized();

        $reader = $this->tokenFor($this->acme, ['hr.employee.read']);
        $this->api($reader)->getJson('/api/v1/hr/employees')->assertOk();
        $this->api($reader)->postJson('/api/v1/hr/employees', $this->payload())->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'matricule' => 'EMP-900',
            'first_name' => 'Amina',
            'last_name' => 'Fictive',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdi',
            ...$overrides,
        ];
    }
}
