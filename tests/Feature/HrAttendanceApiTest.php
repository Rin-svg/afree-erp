<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : présences et récapitulatif mensuel. Données fictives. */
final class HrAttendanceApiTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    private string $acme;

    private string $admin;

    private string $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
        $this->acme = $this->createOrganization('Acme');
        $this->admin = $this->tokenFor($this->acme, self::ALL_PERMISSIONS);
        $this->employee = $this->createEmployee($this->admin);
    }

    public function test_a_day_is_recorded_once_and_a_new_entry_replaces_it(): void
    {
        $this->record('2026-11-02', 'present', '08:00', '17:00')
            ->assertCreated()
            ->assertJsonPath('data.worked_minutes', 540);
        $this->record('2026-11-02', 'present', '08:00', '12:00')
            ->assertCreated()
            ->assertJsonPath('data.worked_minutes', 240);

        $this->assertSame(1, DB::table('hr_attendances')->count());
        $this->assertDatabaseHas('base_audit_log', ['action' => 'hr.attendance.recorded', 'organization_id' => $this->acme]);
    }

    public function test_impossible_entries_are_refused(): void
    {
        $this->record('2026-11-02', 'absent', '08:00', null)->assertUnprocessable();
        $this->record('2026-11-02', 'present', '17:00', '08:00')->assertUnprocessable();
        $this->record(Carbon::tomorrow()->toDateString(), 'present', null, null)->assertUnprocessable();
        $this->record('2025-12-31', 'present', null, null)->assertUnprocessable();
        $this->record('2026-11-02', 'en vacances', null, null)->assertUnprocessable();

        $this->assertSame(0, DB::table('hr_attendances')->count());
    }

    public function test_the_monthly_summary_counts_presence_absence_leave_and_hours(): void
    {
        $this->record('2026-11-02', 'present', '08:00', '17:00')->assertCreated();
        $this->record('2026-11-03', 'present', '08:30', '12:30')->assertCreated();
        $this->record('2026-11-04', 'absent', null, null)->assertCreated();
        $annual = $this->createLeaveType($this->admin, 'annuel', 20);
        $leave = (string) $this->api($this->admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => $this->employee,
            'leave_type_id' => $annual,
            'start_date' => '2026-11-06',
            'end_date' => '2026-11-09',
        ])->assertCreated()->json('data.id');
        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$leave}/approve")->assertOk();

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$this->employee}/attendance-summary?month=2026-11")
            ->assertOk()
            ->assertJsonPath('data.working_days', 21)
            ->assertJsonPath('data.present_days', 2)
            ->assertJsonPath('data.absent_days', 1)
            ->assertJsonPath('data.approved_leave_days', 2)
            ->assertJsonPath('data.unrecorded_days', 16)
            ->assertJsonPath('data.worked_hours', '13.00');
    }

    public function test_attendances_are_listed_by_period(): void
    {
        $this->record('2026-11-02', 'present', null, null)->assertCreated();
        $this->record('2026-11-10', 'present', null, null)->assertCreated();

        $this->api($this->admin)->getJson("/api/v1/hr/attendances?employee_id={$this->employee}&from=2026-11-05&to=2026-11-30")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.work_date', '2026-11-10');
    }

    public function test_reading_does_not_allow_recording(): void
    {
        $reader = $this->tokenFor($this->acme, ['hr.attendance.read']);

        $this->api($reader)->getJson('/api/v1/hr/attendances')->assertOk();
        $this->api($reader)->postJson('/api/v1/hr/attendances', [
            'employee_id' => $this->employee,
            'work_date' => '2026-11-02',
            'status' => 'present',
        ])->assertForbidden();
    }

    /** @return TestResponse<JsonResponse> */
    private function record(string $day, string $status, ?string $checkIn, ?string $checkOut): TestResponse
    {
        return $this->api($this->admin)->postJson('/api/v1/hr/attendances', [
            'employee_id' => $this->employee,
            'work_date' => $day,
            'status' => $status,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
    }
}
