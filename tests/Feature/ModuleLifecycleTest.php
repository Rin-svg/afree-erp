<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ModuleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_module_manifest_and_dependency_graph_validate(): void
    {
        $this->artisan('afree:modules:validate')
            ->expectsOutputToContain('afree_demo')
            ->assertSuccessful();
    }

    public function test_module_can_be_activated_and_disabled_without_dropping_its_data(): void
    {
        $this->artisan('afree:modules:discover')->assertSuccessful();
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'active',
        ]);
        $this->assertTrue(Schema::hasTable('demo_probe'));

        $this->app->register(DemoServiceProvider::class);
        $this->getJson('/api/v1/demo/health')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'module' => 'afree_demo',
                    'status' => 'active',
                ],
            ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'disabled',
        ]);
        $this->assertTrue(Schema::hasTable('demo_probe'));
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'activated',
        ]);
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'disabled',
        ]);
    }
}
