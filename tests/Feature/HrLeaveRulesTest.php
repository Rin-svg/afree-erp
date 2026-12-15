<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : règles complémentaires des congés. Données fictives. */
final class HrLeaveRulesTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    public function test_a_request_keeps_its_reason_and_is_listed_for_the_employee(): void
    {
        $this->activateHr();
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);
        $annual = $this->createLeaveType($admin, 'annuel', 10);

        $this->api($admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => $employee,
            'leave_type_id' => $annual,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-03',
            'reason' => 'Voyage familial',
        ])->assertCreated()->assertJsonPath('data.reason', 'Voyage familial');

        $this->api($admin)->getJson("/api/v1/hr/leave-requests?employee_id={$employee}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.reason', 'Voyage familial');
    }

    public function test_a_deactivated_leave_type_can_be_reactivated(): void
    {
        $this->activateHr();
        $acme = $this->createOrganization('Acme');
        $admin = $this->tokenFor($acme, self::ALL_PERMISSIONS);
        $employee = $this->createEmployee($admin);
        $annual = $this->createLeaveType($admin, 'annuel', 10);

        $this->api($admin)->patchJson("/api/v1/hr/leave-types/{$annual}", ['is_active' => false])->assertOk();

        $this->api($admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => $employee,
            'leave_type_id' => $annual,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-02',
        ])->assertUnprocessable();

        $this->api($admin)->patchJson("/api/v1/hr/leave-types/{$annual}", ['is_active' => true])->assertOk();

        $this->api($admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => $employee,
            'leave_type_id' => $annual,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-02',
        ])->assertCreated();
    }
}
