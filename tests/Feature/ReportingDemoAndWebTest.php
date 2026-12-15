<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Reporting\Console\LoadDemoDataCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fixtures\Reporting\InteractsWithReporting;
use Tests\TestCase;

/**
 * Module 10 : commande de données de démonstration (DONNÉES FICTIVES) et page web.
 */
final class ReportingDemoAndWebTest extends TestCase
{
    use InteractsWithReporting;
    use RefreshDatabase;

    private string $acme;

    protected function setUp(): void
    {
        parent::setUp();

        $this->activateReporting();
        $this->acme = $this->createOrganization('Acme');

        // La console de test existe déjà avant l'enregistrement du provider :
        // on y ajoute la commande à la main (en production, le provider le fait).
        $kernel = $this->app->make(Kernel::class);
        if (! $kernel instanceof ConsoleKernel) {
            $this->fail('La console de test est inattendue.');
        }
        $kernel->registerCommand($this->app->make(LoadDemoDataCommand::class));
    }

    public function test_the_demo_command_loads_fictitious_data_once(): void
    {
        $this->artisan('afree:reporting:demo', ['organization' => $this->acme])
            ->expectsOutputToContain('10 événements fictifs')
            ->assertSuccessful();
        $this->artisan('afree:reporting:demo', ['organization' => $this->acme])
            ->expectsOutputToContain('déjà chargées')
            ->assertSuccessful();

        $this->assertSame(3, DB::table('reporting_fact_sales')->where('organization_id', $this->acme)->count());
        $this->assertSame(0, DB::table('reporting_fact_sales')->where('message_id', 'not like', 'demo-%')->count());
        $this->assertSame(2, DB::table('reporting_fact_employees')->count());
    }

    public function test_the_demo_command_refuses_an_unknown_organization(): void
    {
        $this->artisan('afree:reporting:demo', ['organization' => (string) Str::uuid()])->assertFailed();

        $this->assertSame(0, DB::table('reporting_fact_sales')->count());
    }

    public function test_the_web_page_shows_indicators_and_reports(): void
    {
        $this->seedSampleData($this->acme);
        $reader = $this->userIn($this->acme, ['reporting.dashboard.read']);
        $stranger = $this->userIn($this->acme, []);

        $this->actingAs($stranger)->get(route('reporting.index'))->assertForbidden();
        $this->actingAs($reader)->get(route('reporting.index', ['from' => self::FROM, 'to' => self::TO]))
            ->assertOk()
            ->assertSee(__('reporting::ui.heading'))
            ->assertSee('100000.00 XAF')
            ->assertSee('Ventes par client');
    }
}
