<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\TestCase;

/**
 * Module 10 : tableaux de bord personnalisables par rôle et widgets.
 */
final class ReportingDashboardsApiTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    private string $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->acme = $this->createOrganization('Acme');
        $this->manager = $this->tokenFor($this->acme, ['reporting.dashboard.read', 'reporting.dashboard.manage']);
    }

    public function test_a_dashboard_is_created_updated_and_deleted_with_an_audit_trail(): void
    {
        $id = $this->createDashboard(['name' => 'Direction', 'role_code' => 'direction']);

        $this->withToken($this->manager)->patchJson("/api/v1/reporting/dashboards/{$id}", ['name' => 'Direction générale'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Direction générale');

        $this->withToken($this->manager)->deleteJson("/api/v1/reporting/dashboards/{$id}")->assertNoContent();
        $this->withToken($this->manager)->getJson("/api/v1/reporting/dashboards/{$id}")->assertNotFound();

        foreach (['reporting.dashboard.created', 'reporting.dashboard.updated', 'reporting.dashboard.deleted'] as $action) {
            $this->assertDatabaseHas('base_audit_log', ['action' => $action, 'organization_id' => $this->acme]);
        }
    }

    public function test_widgets_show_the_current_value_of_their_indicator(): void
    {
        $this->seedSampleData($this->acme);
        $id = $this->createDashboard(['name' => 'Ventes']);

        $this->withToken($this->manager)->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'kpi', 'reference' => 'revenue', 'width' => 2])
            ->assertCreated()
            ->assertJsonPath('data.position', 1);
        $this->withToken($this->manager)->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'report', 'reference' => 'ventes_par_client'])
            ->assertCreated()
            ->assertJsonPath('data.position', 2);

        $response = $this->withToken($this->manager)->getJson("/api/v1/reporting/dashboards/{$id}?".$this->period())->assertOk();

        $response->assertJsonPath('data.widgets.0.kpi.value', '100000.00');
        $response->assertJsonPath('data.widgets.1.report.code', 'ventes_par_client');
    }

    public function test_a_widget_must_point_to_an_existing_indicator_or_report(): void
    {
        $id = $this->createDashboard(['name' => 'Ventes']);

        $this->withToken($this->manager)->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'kpi', 'reference' => 'ventes_par_client'])
            ->assertUnprocessable();
        $this->withToken($this->manager)->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'graphique', 'reference' => 'revenue'])
            ->assertUnprocessable();
        $this->withToken($this->manager)->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'kpi', 'reference' => 'revenue', 'width' => 9])
            ->assertUnprocessable();
    }

    public function test_a_widget_can_be_moved_and_removed(): void
    {
        $id = $this->createDashboard(['name' => 'Ventes']);
        $widget = (string) $this->withToken($this->manager)
            ->postJson("/api/v1/reporting/dashboards/{$id}/widgets", ['type' => 'kpi', 'reference' => 'headcount'])
            ->json('data.id');

        $this->withToken($this->manager)->patchJson("/api/v1/reporting/dashboards/{$id}/widgets/{$widget}", ['position' => 5, 'title' => 'Effectif'])
            ->assertOk()
            ->assertJsonPath('data.position', 5);
        $this->withToken($this->manager)->deleteJson("/api/v1/reporting/dashboards/{$id}/widgets/{$widget}")->assertNoContent();

        $this->assertSame(0, DB::table('reporting_widgets')->count());
    }

    public function test_only_one_default_dashboard_per_role(): void
    {
        $first = $this->createDashboard(['name' => 'Commercial 1', 'role_code' => 'commercial', 'is_default' => true]);
        $second = $this->createDashboard(['name' => 'Commercial 2', 'role_code' => 'commercial', 'is_default' => true]);
        $other = $this->createDashboard(['name' => 'Stock', 'role_code' => 'magasinier', 'is_default' => true]);

        $this->assertFalse((bool) DB::table('reporting_dashboards')->where('id', $first)->value('is_default'));
        $this->assertTrue((bool) DB::table('reporting_dashboards')->where('id', $second)->value('is_default'));
        $this->assertTrue((bool) DB::table('reporting_dashboards')->where('id', $other)->value('is_default'));
    }

    public function test_mine_returns_the_dashboards_for_everyone_and_for_the_user_roles(): void
    {
        $this->createDashboard(['name' => 'Pour tous']);
        $this->createDashboard(['name' => 'Commercial', 'role_code' => 'commercial']);
        $this->createDashboard(['name' => 'Stock', 'role_code' => 'magasinier']);
        $seller = $this->tokenFor($this->acme, ['reporting.dashboard.read'], 'commercial');

        $names = collect((array) $this->withToken($seller)->getJson('/api/v1/reporting/dashboards?mine=1')->assertOk()->json('data'))
            ->pluck('name')->sort()->values()->all();

        $this->assertSame(['Commercial', 'Pour tous'], $names);
    }

    public function test_dashboards_of_another_organization_are_invisible(): void
    {
        $id = $this->createDashboard(['name' => 'Direction']);
        $globex = $this->tokenFor($this->createOrganization('Globex'), ['reporting.dashboard.read', 'reporting.dashboard.manage']);

        $this->withToken($globex)->getJson("/api/v1/reporting/dashboards/{$id}")->assertNotFound();
        $this->withToken($globex)->deleteJson("/api/v1/reporting/dashboards/{$id}")->assertNotFound();
        $this->assertSame([], $this->withToken($globex)->getJson('/api/v1/reporting/dashboards')->json('data'));
    }

    public function test_reading_does_not_allow_managing(): void
    {
        $reader = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $this->withToken($reader)->getJson('/api/v1/reporting/dashboards')->assertOk();
        $this->withToken($reader)->postJson('/api/v1/reporting/dashboards', ['name' => 'Interdit'])->assertForbidden();
    }

    /** @param array<string, mixed> $data */
    private function createDashboard(array $data): string
    {
        return (string) $this->withToken($this->manager)->postJson('/api/v1/reporting/dashboards', $data)
            ->assertCreated()
            ->json('data.id');
    }
}
