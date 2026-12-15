<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Hr\Contracts\Events\LeaveApproved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Hr\InteractsWithHr;
use Tests\TestCase;

/** Module 9 (afree_hr) : types de congé, demandes, validation et soldes. Données fictives. */
final class HrLeavesApiTest extends TestCase
{
    use InteractsWithHr;
    use RefreshDatabase;

    private string $acme;

    private string $admin;

    private string $employee;

    private string $annual;

    private string $sick;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateHr();
        $this->acme = $this->createOrganization('Acme');
        $this->admin = $this->tokenFor($this->acme, self::ALL_PERMISSIONS);
        $this->employee = $this->createEmployee($this->admin);
        $this->annual = $this->createLeaveType($this->admin, 'annuel', 10);
        $this->sick = $this->createLeaveType($this->admin, 'maladie', null);
    }

    public function test_leave_types_are_listed_updated_and_their_code_is_unique(): void
    {
        $this->api($this->admin)->postJson('/api/v1/hr/leave-types', ['code' => 'ANNUEL', 'name' => 'Doublon'])->assertUnprocessable();

        $this->api($this->admin)->patchJson("/api/v1/hr/leave-types/{$this->annual}", ['annual_allowance' => 24])
            ->assertOk()
            ->assertJsonPath('data.annual_allowance', '24.0');
        $this->api($this->admin)->getJson('/api/v1/hr/leave-types')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'annuel')
            ->assertJsonPath('data.1.code', 'maladie')
            ->assertJsonPath('data.1.annual_allowance', null);
    }

    public function test_a_request_counts_working_days_and_reduces_the_balance(): void
    {
        // Du vendredi au lundi : 2 jours ouvrés.
        $this->request('2026-11-06', '2026-11-09')
            ->assertCreated()
            ->assertJsonPath('data.days', '2.0')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.leave_type', 'annuel');

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$this->employee}/leave-balances?year=2026")
            ->assertOk()
            ->assertJsonPath('data.0.leave_type', 'annuel')
            ->assertJsonPath('data.0.pending', '2.0')
            ->assertJsonPath('data.0.remaining', '8.0')
            ->assertJsonPath('data.1.remaining', null);
    }

    public function test_overlapping_or_too_long_requests_are_refused(): void
    {
        $this->request('2026-11-06', '2026-11-09')->assertCreated();

        $this->request('2026-11-09', '2026-11-10')->assertConflict();
        // 11 jours ouvrés alors qu'il en reste 8.
        $this->request('2026-11-16', '2026-11-30')->assertConflict();
        // Sans plafond, la maladie n'a pas de solde à respecter.
        $this->request('2026-11-16', '2026-11-30', $this->sick)->assertCreated()->assertJsonPath('data.days', '11.0');
    }

    public function test_badly_formed_requests_are_refused(): void
    {
        $this->request('2026-11-10', '2026-11-09')->assertUnprocessable();
        $this->request('2026-12-31', '2027-01-01')->assertUnprocessable();
        // Un samedi et un dimanche : aucun jour ouvré.
        $this->request('2026-11-07', '2026-11-08')->assertUnprocessable();
        $this->request('2025-12-01', '2025-12-02')->assertUnprocessable();
        $this->api($this->admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => '00000000-0000-4000-8000-000000000000',
            'leave_type_id' => $this->annual,
            'start_date' => '2026-11-06',
            'end_date' => '2026-11-06',
        ])->assertUnprocessable();

        $this->api($this->admin)->patchJson("/api/v1/hr/leave-types/{$this->annual}", ['is_active' => false])->assertOk();
        $this->request('2026-11-06', '2026-11-06')->assertUnprocessable();
    }

    public function test_an_approved_request_publishes_an_event_and_cannot_be_decided_again(): void
    {
        $id = (string) $this->request('2026-11-06', '2026-11-09')->json('data.id');
        $events = EventPublisherFake::install($this->app);

        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$id}/approve", ['comment' => 'Bon congé'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.decision_comment', 'Bon congé');

        $events->assertPublished(LeaveApproved::class, fn (LeaveApproved $event): bool => $event->leaveRequestId === $id
            && $event->employeeId === $this->employee
            && $event->days === '2.0'
            && $event->leaveType === 'annuel');
        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$id}/reject")->assertConflict();
        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$id}/cancel")->assertConflict();
        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$this->employee}/leave-balances?year=2026")
            ->assertJsonPath('data.0.approved', '2.0')
            ->assertJsonPath('data.0.pending', '0.0');
    }

    public function test_rejected_and_cancelled_requests_give_the_days_back(): void
    {
        $rejected = (string) $this->request('2026-11-02', '2026-11-03')->json('data.id');
        $cancelled = (string) $this->request('2026-11-04', '2026-11-05')->json('data.id');

        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$rejected}/reject", ['comment' => 'Période chargée'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$cancelled}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->api($this->admin)->getJson("/api/v1/hr/employees/{$this->employee}/leave-balances?year=2026")
            ->assertJsonPath('data.0.remaining', '10.0');
        $this->api($this->admin)->getJson('/api/v1/hr/leave-requests?status=rejected')->assertJsonPath('meta.total', 1);
    }

    public function test_a_manager_cannot_decide_on_their_own_request(): void
    {
        $manager = $this->userIn($this->acme, self::ALL_PERMISSIONS);
        $managerToken = $this->tokenOf($manager, self::ALL_PERMISSIONS);
        $managerFile = $this->createEmployee($this->admin, ['user_id' => $manager->id]);
        $id = (string) $this->request('2026-11-06', '2026-11-06', null, $managerFile)->json('data.id');

        $this->api($managerToken)->postJson("/api/v1/hr/leave-requests/{$id}/approve")->assertConflict();
        $this->api($this->admin)->postJson("/api/v1/hr/leave-requests/{$id}/approve")->assertOk();
    }

    public function test_leaving_cancels_pending_requests_after_the_last_day(): void
    {
        $before = (string) $this->request('2026-11-02', '2026-11-02')->json('data.id');
        $after = (string) $this->request('2026-11-16', '2026-11-17')->json('data.id');

        $this->api($this->admin)->postJson("/api/v1/hr/employees/{$this->employee}/terminate", ['termination_date' => '2026-11-13'])->assertOk();

        $this->assertSame('pending', DB::table('hr_leave_requests')->where('id', $before)->value('status'));
        $this->assertSame('cancelled', DB::table('hr_leave_requests')->where('id', $after)->value('status'));
        $this->request('2026-11-03', '2026-11-03')->assertConflict();
    }

    public function test_requesting_does_not_allow_approving(): void
    {
        $id = (string) $this->request('2026-11-06', '2026-11-06')->json('data.id');
        $employeeToken = $this->tokenFor($this->acme, ['hr.leave.read', 'hr.leave.request']);

        $this->api($employeeToken)->postJson("/api/v1/hr/leave-requests/{$id}/approve")->assertForbidden();
        $this->api($employeeToken)->getJson("/api/v1/hr/leave-requests/{$id}")->assertOk()->assertJsonPath('data.status', 'pending');
    }

    /** @return TestResponse<JsonResponse> */
    private function request(string $start, string $end, ?string $leaveType = null, ?string $employee = null): TestResponse
    {
        return $this->api($this->admin)->postJson('/api/v1/hr/leave-requests', [
            'employee_id' => $employee ?? $this->employee,
            'leave_type_id' => $leaveType ?? $this->annual,
            'start_date' => $start,
            'end_date' => $end,
        ]);
    }
}
