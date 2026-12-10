<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Ui\Test\UiTestServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_base_dashboard_renders_without_an_active_business_module(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Afree-ERP')
            ->assertSee('Vue d’ensemble')
            ->assertSee('Monolithe modulaire')
            ->assertSee('Socle actif');
    }

    public function test_active_ui_test_module_renders_and_is_listed_in_the_dashboard(): void
    {
        $this->artisan('afree:modules:discover')->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_ui_test'])->assertSuccessful();
        $this->app->register(UiTestServiceProvider::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Module de test')
            ->assertSee('href="/ui-test"', escape: false);

        $this->get('/ui-test')
            ->assertOk()
            ->assertSee('Module activé')
            ->assertSee('Routage modulaire')
            ->assertSee('Layout partagé chargé par le module');

        $this->getJson('/api/v1/ui-test/health')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'module' => 'afree_ui_test',
                    'status' => 'active',
                ],
            ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_ui_test'])->assertSuccessful();

        $this->get('/ui-test')->assertNotFound();
        $this->getJson('/api/v1/ui-test/health')->assertNotFound();
    }
}
