<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : gestion des employés et des congés depuis les écrans web. */
final class HrWebManagementTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    private string $acme;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
        $this->acme = $this->createOrganization('Acme');
        $this->admin = $this->userIn($this->acme, self::ALL_PERMISSIONS);
    }

    public function test_the_management_screens_require_the_write_permissions(): void
    {
        $reader = $this->userIn($this->acme, ['hr.employee.read', 'hr.leave.read']);

        $this->actingAs($reader)->get(route('hr.employees.create'))->assertForbidden();
        $this->actingAs($reader)->post(route('hr.employees.store'), [])->assertForbidden();
        $this->actingAs($reader)->get(route('hr.leave-types.create'))->assertForbidden();
        $this->actingAs($reader)->get(route('hr.leave-requests.create'))->assertForbidden();
        $this->actingAs($reader)->post(route('hr.leave-requests.store'), [])->assertForbidden();

        $this->actingAs($reader)->get(route('hr.leave-types.index'))
            ->assertOk()
            ->assertSee(__('hr::ui.leave_types.empty'));
        $this->actingAs($reader)->get(route('hr.leave-requests.index'))
            ->assertOk()
            ->assertSee(__('hr::ui.leave_requests.empty'));
    }

    public function test_an_employee_can_be_created_updated_and_terminated_from_the_web_interface(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('hr.employees.create'))
            ->assertOk()
            ->assertSee(__('hr::ui.create.heading'));

        $this->post(route('hr.employees.store'), [
            'matricule' => 'emp-100',
            'first_name' => 'Karl',
            'last_name' => 'Gbade',
            'email' => 'karl@example.test',
            'phone' => '0102030405',
            'job_title' => 'Développeur',
            'department' => 'Informatique',
            'hire_date' => '2026-02-02',
            'contract_type' => 'cdi',
        ])->assertSessionHas('status', __('hr::ui.messages.employee_created'));

        $row = DB::table('hr_employees')->where('matricule', 'EMP-100')->first();
        $this->assertNotNull($row);
        $id = (string) $row->id;

        $this->get(route('hr.employees.show', ['employee' => $id]))
            ->assertOk()
            ->assertSee('Karl Gbade')
            ->assertSee(__('hr::ui.show.edit'));

        $this->get(route('hr.employees.edit', ['employee' => $id]))
            ->assertOk()
            ->assertSee('EMP-100');

        $this->patch(route('hr.employees.update', ['employee' => $id]), [
            'matricule' => 'EMP-100',
            'first_name' => 'Karl',
            'last_name' => 'Gbade',
            'job_title' => 'Lead développeur',
            'hire_date' => '2026-02-02',
            'contract_type' => 'cdi',
        ])->assertSessionHas('status', __('hr::ui.messages.employee_updated'));

        $this->assertDatabaseHas('hr_employees', ['id' => $id, 'job_title' => 'Lead développeur']);

        $this->post(route('hr.employees.terminate', ['employee' => $id]), [
            'termination_date' => '2026-06-30',
            'reason' => 'Fin de contrat',
        ])->assertSessionHas('status', __('hr::ui.messages.employee_terminated'));

        $this->assertDatabaseHas('hr_employees', [
            'id' => $id,
            'status' => 'terminated',
            'termination_date' => '2026-06-30',
        ]);

        $this->get(route('hr.employees.edit', ['employee' => $id]))
            ->assertRedirect(route('hr.employees.show', ['employee' => $id]))
            ->assertSessionHasErrors('hr');
    }

    public function test_a_duplicate_matricule_is_shown_on_the_employee_form(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'matricule' => 'EMP-200',
            'first_name' => 'Awa',
            'last_name' => 'Bella',
            'hire_date' => '2026-01-05',
            'contract_type' => 'cdd',
        ];

        $this->post(route('hr.employees.store'), $payload)->assertSessionHas('status');

        $this->from(route('hr.employees.create'))
            ->post(route('hr.employees.store'), $payload)
            ->assertRedirect(route('hr.employees.create'))
            ->assertSessionHasErrors('hr');
    }

    public function test_leave_types_can_be_created_and_updated_from_the_web_interface(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('hr.leave-types.store'), [
            'code' => 'annuel',
            'name' => 'Congé annuel',
            'is_paid' => '1',
            'annual_allowance' => '24',
            'is_active' => '1',
        ])->assertSessionHas('status', __('hr::ui.messages.leave_type_created'));

        $row = DB::table('hr_leave_types')->where('code', 'annuel')->first();
        $this->assertNotNull($row);
        $id = (string) $row->id;

        $this->get(route('hr.leave-types.edit', ['leaveType' => $id]))
            ->assertOk()
            ->assertSee('Congé annuel');

        $this->patch(route('hr.leave-types.update', ['leaveType' => $id]), [
            'code' => 'annuel',
            'name' => 'Congé annuel payé',
            'is_paid' => '1',
            'annual_allowance' => '30',
            'is_active' => '1',
        ])->assertSessionHas('status', __('hr::ui.messages.leave_type_updated'));

        $this->assertDatabaseHas('hr_leave_types', ['id' => $id, 'name' => 'Congé annuel payé']);
    }

    public function test_a_leave_request_can_be_created_approved_and_cancelled_from_the_web_interface(): void
    {
        $token = $this->tokenFor($this->acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($token, ['first_name' => 'Awa', 'last_name' => 'Bella']);
        $leaveType = $this->createLeaveType($token, 'annuel', 10);

        $this->actingAs($this->admin);

        $this->get(route('hr.leave-requests.create'))
            ->assertOk()
            ->assertSee('Awa Bella');

        $this->post(route('hr.leave-requests.store'), [
            'employee_id' => $employee,
            'leave_type_id' => $leaveType,
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-04',
            'reason' => 'Congé personnel',
        ])->assertSessionHas('status', __('hr::ui.messages.leave_requested'));

        $row = DB::table('hr_leave_requests')->where('employee_id', $employee)->first();
        $this->assertNotNull($row);
        $id = (string) $row->id;
        $this->assertSame('pending', $row->status);

        $this->get(route('hr.leave-requests.index'))
            ->assertOk()
            ->assertSee('Awa Bella')
            ->assertSee(__('hr::ui.leave_requests.approve'));

        $this->post(route('hr.leave-requests.approve', ['leaveRequest' => $id]))
            ->assertSessionHas('status', __('hr::ui.messages.leave_approved'));
        $this->assertDatabaseHas('hr_leave_requests', ['id' => $id, 'status' => 'approved']);

        $this->post(route('hr.leave-requests.store'), [
            'employee_id' => $employee,
            'leave_type_id' => $leaveType,
            'start_date' => '2026-04-06',
            'end_date' => '2026-04-07',
        ])->assertSessionHas('status', __('hr::ui.messages.leave_requested'));

        $second = DB::table('hr_leave_requests')->where('start_date', '2026-04-06')->first();
        $this->assertNotNull($second);

        $this->post(route('hr.leave-requests.cancel', ['leaveRequest' => (string) $second->id]))
            ->assertSessionHas('status', __('hr::ui.messages.leave_cancelled'));
        $this->assertDatabaseHas('hr_leave_requests', ['id' => $second->id, 'status' => 'cancelled']);
    }

    public function test_attendance_can_be_recorded_from_the_web_interface(): void
    {
        $token = $this->tokenFor($this->acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($token, ['first_name' => 'Awa', 'last_name' => 'Bella']);
        $this->forgetAuthentication();

        $this->actingAs($this->admin)->get(route('hr.attendances.index'))
            ->assertOk()
            ->assertSee(__('hr::ui.attendances.record_title'));

        $this->actingAs($this->admin)->post(route('hr.attendances.store'), [
            'employee_id' => $employee,
            'work_date' => '2026-11-02',
            'status' => 'present',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'note' => 'Journée complète',
        ])->assertRedirect(route('hr.attendances.index'))
            ->assertSessionHas('status', __('hr::ui.messages.attendance_recorded'));

        $this->assertSame(1, DB::table('hr_attendances')->count());

        $this->actingAs($this->admin)->get(route('hr.attendances.index'))
            ->assertOk()
            ->assertSee('2026-11-02')
            ->assertSee('Awa Bella')
            ->assertSee(__('hr::ui.attendance_status.present'));

        // Une absence ne peut pas porter d'heures.
        $this->actingAs($this->admin)
            ->from(route('hr.attendances.index'))
            ->post(route('hr.attendances.store'), [
                'employee_id' => $employee,
                'work_date' => '2026-11-03',
                'status' => 'absent',
                'check_in' => '08:00',
            ])
            ->assertRedirect(route('hr.attendances.index'))
            ->assertSessionHasErrors('hr');

        $this->assertSame(1, DB::table('hr_attendances')->count());
    }

    public function test_attendance_web_screens_check_permissions(): void
    {
        $employee = $this->createEmployee($this->tokenFor($this->acme, self::ALL_PERMISSIONS));
        $reader = $this->userIn($this->acme, ['hr.attendance.read']);

        $this->actingAs($reader)->get(route('hr.attendances.index'))->assertOk();
        $this->actingAs($reader)->post(route('hr.attendances.store'), [
            'employee_id' => $employee,
            'work_date' => '2026-11-02',
            'status' => 'present',
        ])->assertForbidden();
    }
}
