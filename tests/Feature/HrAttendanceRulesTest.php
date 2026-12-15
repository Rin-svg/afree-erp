<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : règles complémentaires des présences. Données fictives. */
final class HrAttendanceRulesTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    public function test_a_note_is_stored_and_cleared_when_the_day_is_replaced(): void
    {
        $this->activateHr();
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);

        $this->record($admin, $employee, '2026-11-02', 'present', '08:00', '17:00', 'Retard de transport')
            ->assertCreated()
            ->assertJsonPath('data.note', 'Retard de transport');

        $this->record($admin, $employee, '2026-11-02', 'present', '08:00', '17:00')
            ->assertCreated()
            ->assertJsonPath('data.note', null);
    }

    public function test_a_day_after_the_leaving_date_is_refused(): void
    {
        $this->activateHr();
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);

        $this->api($admin)->postJson("/api/v1/hr/employees/{$employee}/terminate", [
            'termination_date' => '2026-11-13',
        ])->assertOk();

        $this->record($admin, $employee, '2026-11-16', 'present', null, null)->assertUnprocessable();
        $this->record($admin, $employee, '2026-11-13', 'present', null, null)->assertCreated();
    }

    /** @return TestResponse<JsonResponse> */
    private function record(
        string $token,
        string $employee,
        string $day,
        string $status,
        ?string $checkIn,
        ?string $checkOut,
        ?string $note = null,
    ): TestResponse {
        return $this->api($token)->postJson('/api/v1/hr/attendances', [
            'employee_id' => $employee,
            'work_date' => $day,
            'status' => $status,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'note' => $note,
        ]);
    }
}
