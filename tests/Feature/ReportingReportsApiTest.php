<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Reporting\Application\SourceAvailability;
use Afree\Reporting\Contracts\Events\ReportGenerated;
use Afree\Reporting\Domain\SourceModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Reporting\FixedSourceAvailability;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\TestCase;

/**
 * Module 10 : rapports prédéfinis et export CSV. DONNÉES FICTIVES.
 */
final class ReportingReportsApiTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->acme = $this->createOrganization('Acme');
        $this->token = $this->tokenFor($this->acme, ['reporting.report.run', 'reporting.export.run']);
    }

    public function test_the_predefined_reports_are_listed(): void
    {
        $codes = collect((array) $this->withToken($this->token)->getJson('/api/v1/reporting/reports')->assertOk()->json('data'))
            ->pluck('code')->sort()->values()->all();

        $this->assertSame([
            'effectifs_par_departement', 'factures_impayees', 'mouvements_de_stock',
            'ventes_par_client', 'ventes_par_produit',
        ], $codes);
    }

    public function test_sales_by_customer_is_computed_and_the_run_is_recorded(): void
    {
        $this->seedSampleData($this->acme);
        $events = EventPublisherFake::install($this->app);

        $response = $this->withToken($this->token)
            ->postJson('/api/v1/reporting/reports/ventes_par_client/run?'.$this->period())
            ->assertOk();

        $response->assertJsonPath('data.status', 'completed');
        $response->assertJsonPath('data.rows', [
            ['customer_name' => 'Client fictif A', 'orders' => 1, 'amount_excl_tax' => '80000.00'],
            ['customer_name' => 'Client fictif B', 'orders' => 1, 'amount_excl_tax' => '20000.00'],
        ]);
        $runId = (string) $response->json('data.run_id');
        $this->assertDatabaseHas('reporting_report_runs', [
            'id' => $runId, 'organization_id' => $this->acme, 'report_code' => 'ventes_par_client',
            'status' => 'completed', 'format' => 'json', 'row_count' => 2,
        ]);
        $events->assertPublished(ReportGenerated::class, static fn (ReportGenerated $event): bool => $event->payload()['run_id'] === $runId);
    }

    public function test_unpaid_invoices_show_what_remains_and_which_are_late(): void
    {
        $this->seedSampleData($this->acme);

        $rows = $this->withToken($this->token)
            ->postJson('/api/v1/reporting/reports/factures_impayees/run?'.$this->period())
            ->assertOk()
            ->json('data.rows');

        $this->assertSame('FAC-0001', $rows[0]['invoice_number']);
        $this->assertSame('56000.00', $rows[0]['remaining']);
        $this->assertTrue($rows[0]['is_overdue']);
        $this->assertSame('FAC-0002', $rows[1]['invoice_number']);
        $this->assertFalse($rows[1]['is_overdue']);
    }

    public function test_the_report_is_exported_as_csv(): void
    {
        $this->seedSampleData($this->acme);

        $response = $this->withToken($this->token)
            ->get('/api/v1/reporting/reports/ventes_par_produit/export?format=csv&'.$this->period())
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $lines = preg_split('/\r?\n/', trim(substr((string) $response->getContent(), 3)));
        $this->assertSame('Produit;Quantité;"Montant HT"', $lines[0]);
        $this->assertSame('"Article fictif 1";14.000;70000.00', $lines[1]);
        $this->assertDatabaseHas('reporting_report_runs', ['report_code' => 'ventes_par_produit', 'format' => 'csv']);
    }

    public function test_an_unsupported_format_or_an_unknown_report_is_refused(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/reporting/reports/ventes_par_client/export?format=pdf')->assertUnprocessable();
        $this->withToken($this->token)->postJson('/api/v1/reporting/reports/rapport_inconnu/run')->assertNotFound();
    }

    public function test_a_report_whose_source_is_inactive_says_data_is_unavailable(): void
    {
        $this->app->instance(SourceAvailability::class, new FixedSourceAvailability([SourceModule::Sales]));
        $events = EventPublisherFake::install($this->app);

        $this->withToken($this->token)
            ->postJson('/api/v1/reporting/reports/effectifs_par_departement/run')
            ->assertOk()
            ->assertJsonPath('data.status', 'unavailable')
            ->assertJsonPath('data.message', 'Données indisponibles')
            ->assertJsonPath('data.rows', []);

        $events->assertNothingPublished();
    }

    public function test_export_needs_its_own_permission(): void
    {
        $reader = $this->tokenFor($this->acme, ['reporting.report.run']);

        $this->withToken($reader)->get('/api/v1/reporting/reports/ventes_par_client/export')->assertForbidden();
    }
}
