<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : écrans web de gestion des congés et des présences. Données fictives. */
final class HrWebManagementTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
    }

    public function test_a_leave_request_can_be_created_approved_rejected_and_cancelled_from_web_screens(): void
    {
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin, ['first_name' => 'Awa', 'last_name' => 'Bella']);
        $annual = $this->createLeaveType($admin, 'annuel', 10);
        $this->forgetAuthentication();
        $manager = $this->userIn($acme, self::ALL_PERMISSIONS);

        $this->actingAs($manager)->get(route('hr.leaves.create'))
            ->assertOk()
            ->assertSee(__('hr::ui.leaves.create_heading'));

        // Une période inversée est refusée par la règle métier.
        $this->actingAs($manager)
            ->from(route('hr.leaves.create'))
            ->post(route('hr.leaves.store'), [
                'employee_id' => $employee,
                'leave_type_id' => $annual,
                'start_date' => '2026-11-10',
                'end_date' => '2026-11-09',
            ])
            ->assertRedirect(route('hr.leaves.create'))
            ->assertSessionHasErrors('hr');

        $this->postLeave($manager, $employee, $annual, '2026-11-06', '2026-11-09');
        $approved = $this->latestLeave($employee);
        $this->actingAs($manager)->get(route('hr.leaves.index'))
            ->assertOk()
            ->assertSee('Awa Bella')
            ->assertSee(__('hr::ui.leaves.approve'));
        $this->actingAs($manager)->post(route('hr.leaves.approve', ['leaveRequest' => $approved]))
            ->assertRedirect(route('hr.leaves.index'))
            ->assertSessionHas('status');
        $this->assertSame('approved', DB::table('hr_leave_requests')->where('id', $approved)->value('status'));

        $this->postLeave($manager, $employee, $annual, '2026-11-16', '2026-11-17');
        $rejected = $this->latestLeave($employee);
        $this->actingAs($manager)->post(route('hr.leaves.reject', ['leaveRequest' => $rejected]))
            ->assertRedirect(route('hr.leaves.index'));
        $this->assertSame('rejected', DB::table('hr_leave_requests')->where('id', $rejected)->value('status'));

        $this->postLeave($manager, $employee, $annual, '2026-11-23', '2026-11-23');
        $cancelled = $this->latestLeave($employee);
        $this->actingAs($manager)->post(route('hr.leaves.cancel', ['leaveRequest' => $cancelled]))
            ->assertRedirect(route('hr.leaves.index'));
        $this->assertSame('cancelled', DB::table('hr_leave_requests')->where('id', $cancelled)->value('status'));
    }

    public function test_leave_web_screens_check_permissions(): void
    {
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);
        $annual = $this->createLeaveType($admin, 'annuel', 10);
        $this->forgetAuthentication();
        $stranger = $this->userIn($acme, []);
        $reader = $this->userIn($acme, ['hr.leave.read']);

        $this->actingAs($stranger)->get(route('hr.leaves.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('hr.leaves.index'))->assertOk();
        $this->actingAs($reader)->get(route('hr.leaves.create'))->assertForbidden();
        $this->actingAs($reader)->post(route('hr.leaves.store'), [
            'employee_id' => $employee,
            'leave_type_id' => $annual,
            'start_date' => '2026-11-06',
            'end_date' => '2026-11-06',
        ])->assertForbidden();
    }

    public function test_leave_types_can_be_created_and_updated_from_web_screens(): void
    {
        $acme = $this->createOrganization('Acme');
        $manager = $this->userIn($acme, self::ALL_PERMISSIONS);

        $this->actingAs($manager)->get(route('hr.leave-types.create'))
            ->assertOk()
            ->assertSee(__('hr::ui.leave_types.create_heading'));

        $this->actingAs($manager)->post(route('hr.leave-types.store'), [
            'code' => 'RTT',
            'name' => 'RTT',
            'is_paid' => '1',
            'annual_allowance' => '12',
            'is_active' => '1',
        ])->assertRedirect(route('hr.leave-types.index'))->assertSessionHas('status');

        $id = (string) DB::table('hr_leave_types')->where('code', 'rtt')->value('id');
        $this->assertNotSame('', $id);

        $this->actingAs($manager)->get(route('hr.leave-types.index'))
            ->assertOk()
            ->assertSee('RTT');

        $this->actingAs($manager)->get(route('hr.leave-types.edit', ['leaveType' => $id]))
            ->assertOk()
            ->assertSee('RTT');

        $this->actingAs($manager)->patch(route('hr.leave-types.update', ['leaveType' => $id]), [
            'code' => 'rtt',
            'name' => 'Congés RTT',
            'is_paid' => '0',
            'annual_allowance' => '',
            'is_active' => '1',
        ])->assertRedirect(route('hr.leave-types.index'))->assertSessionHas('status');

        $this->assertSame('Congés RTT', DB::table('hr_leave_types')->where('id', $id)->value('name'));
        $this->assertNull(DB::table('hr_leave_types')->where('id', $id)->value('annual_allowance'));

        $this->actingAs($manager)
            ->from(route('hr.leave-types.create'))
            ->post(route('hr.leave-types.store'), [
                'code' => 'rtt',
                'name' => 'Doublon',
                'is_paid' => '0',
                'is_active' => '1',
            ])
            ->assertRedirect(route('hr.leave-types.create'))
            ->assertSessionHasErrors('hr');
    }

    public function test_attendance_can_be_recorded_and_listed_from_web_screens(): void
    {
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin, ['first_name' => 'Awa', 'last_name' => 'Bella']);
        $this->forgetAuthentication();
        $manager = $this->userIn($acme, self::ALL_PERMISSIONS);

        $this->actingAs($manager)->get(route('hr.attendances.index'))
            ->assertOk()
            ->assertSee(__('hr::ui.attendances.record_title'));

        $this->actingAs($manager)->post(route('hr.attendances.store'), [
            'employee_id' => $employee,
            'work_date' => '2026-11-02',
            'status' => 'present',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'note' => 'Journée complète',
        ])->assertRedirect(route('hr.attendances.index'))->assertSessionHas('status');

        $this->assertSame(1, DB::table('hr_attendances')->count());
        $this->actingAs($manager)->get(route('hr.attendances.index'))
            ->assertOk()
            ->assertSee('2026-11-02')
            ->assertSee('Awa Bella')
            ->assertSee(__('hr::ui.attendance_status.present'));

        // Une absence ne peut pas porter d'heures.
        $this->actingAs($manager)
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
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);
        $this->forgetAuthentication();
        $reader = $this->userIn($acme, ['hr.attendance.read']);

        $this->actingAs($reader)->get(route('hr.attendances.index'))->assertOk();
        $this->actingAs($reader)->post(route('hr.attendances.store'), [
            'employee_id' => $employee,
            'work_date' => '2026-11-02',
            'status' => 'present',
        ])->assertForbidden();
    }

    private function postLeave(User $user, string $employee, string $leaveType, string $start, string $end): void
    {
        $this->actingAs($user)->post(route('hr.leaves.store'), [
            'employee_id' => $employee,
            'leave_type_id' => $leaveType,
            'start_date' => $start,
            'end_date' => $end,
        ])->assertRedirect(route('hr.leaves.index'))->assertSessionHas('status');
    }

    private function latestLeave(string $employee): string
    {
        $id = DB::table('hr_leave_requests')
            ->where('employee_id', $employee)
            ->where('status', 'pending')
            ->value('id');

        return (string) $id;
    }
}
