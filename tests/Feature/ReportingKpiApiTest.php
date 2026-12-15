<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Reporting\KpiProvider;
use Afree\Base\Contracts\Reporting\KpiValue;
use Afree\Reporting\Domain\SourceModule;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Fixtures\Reporting\FixedSourceAvailability;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\TestCase;

/**
 * Module 10 : indicateurs (KPI). DONNÉES FICTIVES (voir seedSampleData()).
 */
final class ReportingKpiApiTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->acme = $this->createOrganization('Acme');
    }

    public function test_indicators_are_computed_from_the_simulated_events(): void
    {
        $this->seedSampleData($this->acme);
        $token = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $response = $this->withToken($token)->getJson('/api/v1/reporting/kpis?'.$this->period())->assertOk();

        $response->assertJsonPath('meta.period', ['from' => self::FROM, 'to' => self::TO]);
        $response->assertJsonPath('meta.currency', 'XAF');
        $this->assertSame([
            'revenue' => '100000.00',
            'orders_count' => '3',
            'payments_received' => '40000.00',
            'receivables' => '80000.00',
            'overdue_receivables' => '56000.00',
            'stock_value' => '18000.00',
            'stock_outs' => '1',
            'headcount' => '2',
        ], $this->values($response));
    }

    public function test_amounts_are_filtered_by_currency(): void
    {
        $this->seedSampleData($this->acme);
        $token = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $response = $this->withToken($token)->getJson('/api/v1/reporting/kpis?'.$this->period().'&currency=eur')->assertOk();

        $this->assertSame('100.00', $this->values($response)['revenue']);
        $response->assertJsonPath('data.0.unit', 'EUR');
    }

    public function test_an_inactive_source_module_gives_unavailable_data_instead_of_an_error(): void
    {
        $this->app->instance(\Afree\Reporting\Application\SourceAvailability::class, new FixedSourceAvailability([SourceModule::Sales]));
        $this->seedSampleData($this->acme);
        $token = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $response = $this->withToken($token)->getJson('/api/v1/reporting/kpis?'.$this->period())->assertOk();

        $kpis = collect($response->json('data'))->keyBy('code');
        $this->assertSame('ok', $kpis['revenue']['status']);
        $this->assertSame('unavailable', $kpis['headcount']['status']);
        $this->assertNull($kpis['headcount']['value']);
        $this->assertSame('Données indisponibles', $kpis['headcount']['message']);
    }

    public function test_figures_of_another_organization_are_never_counted(): void
    {
        $this->seedSampleData($this->acme);
        $globex = $this->createOrganization('Globex');
        $token = $this->tokenFor($globex, ['reporting.dashboard.read']);

        $response = $this->withToken($token)->getJson('/api/v1/reporting/kpis?'.$this->period())->assertOk();

        $this->assertSame('0.00', $this->values($response)['revenue']);
        $this->assertSame('0', $this->values($response)['headcount']);
    }

    public function test_a_module_can_add_its_own_indicator_through_the_kpi_provider_contract(): void
    {
        $this->app->bind('test.kpi_provider', static fn (): KpiProvider => new class implements KpiProvider
        {
            public function moduleId(): string
            {
                return 'afree_fictif';
            }

            public function kpis(DateTimeImmutable $from, DateTimeImmutable $to): array
            {
                return [new KpiValue('fictitious_tickets', 'Tickets fictifs', '7', null)];
            }
        });
        $this->app->tag(['test.kpi_provider'], KpiProvider::TAG);
        $token = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $response = $this->withToken($token)->getJson('/api/v1/reporting/kpis')->assertOk();

        $this->assertSame('7', $this->values($response)['fictitious_tickets']);
    }

    public function test_access_requires_a_token_and_the_read_permission(): void
    {
        $this->getJson('/api/v1/reporting/kpis')->assertUnauthorized();

        $token = $this->tokenFor($this->acme, ['reporting.report.run']);
        $this->withToken($token)->getJson('/api/v1/reporting/kpis')->assertForbidden();
    }

    public function test_an_inverted_period_is_refused(): void
    {
        $token = $this->tokenFor($this->acme, ['reporting.dashboard.read']);

        $this->withToken($token)->getJson('/api/v1/reporting/kpis?from=2026-11-30&to=2026-11-01')
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    /** @return array<string, string|null> */
    private function values(TestResponse $response): array
    {
        return collect($response->json('data'))->pluck('value', 'code')->all();
    }
}
