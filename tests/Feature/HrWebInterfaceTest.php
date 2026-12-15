<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : écrans de consultation. Données fictives. */
final class HrWebInterfaceTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
    }

    public function test_the_list_and_the_employee_page_require_the_read_permission(): void
    {
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin, ['first_name' => 'Awa', 'last_name' => 'Bella', 'matricule' => 'EMP-042']);
        $this->forgetAuthentication();
        $reader = $this->userIn($acme, ['hr.employee.read', 'hr.leave.read', 'hr.attendance.read']);
        $stranger = $this->userIn($acme, []);

        $this->actingAs($stranger)->get(route('hr.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('hr.index'))
            ->assertOk()
            ->assertSee(__('hr::ui.index.heading'))
            ->assertSee('Awa Bella')
            ->assertSee('EMP-042');
        $this->actingAs($reader)->get(route('hr.employees.show', ['employee' => $employee]))
            ->assertOk()
            ->assertSee('Awa Bella')
            ->assertSee(__('hr::ui.show.balances'))
            ->assertSee(__('hr::ui.show.summary'));
    }

    public function test_an_employee_of_another_organization_is_not_found(): void
    {
        $acme = $this->createOrganization('Acme');
        $employee = $this->createEmployee($this->tokenFor($acme, self::ALL_PERMISSIONS));
        $this->forgetAuthentication();
        $other = $this->userIn($this->createOrganization('Globex'), ['hr.employee.read']);

        $this->actingAs($other)->get(route('hr.employees.show', ['employee' => $employee]))->assertNotFound();
    }
}
