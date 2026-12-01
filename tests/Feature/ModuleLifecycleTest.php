<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Events\Modules\ModuleActivated;
use Afree\Base\Modules\DiscoveredModule;
use Afree\Base\Modules\ModuleMigrator;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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

        $probeId = (string) Str::uuid();
        DB::table('demo_probe')->insert([
            'id' => $probeId,
            'organization_id' => (string) Str::uuid(),
            'status' => 'ready',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'disabled',
        ]);
        $this->getJson('/api/v1/demo/health')->assertNotFound();
        $this->assertTrue(Schema::hasTable('demo_probe'));
        $this->assertDatabaseHas('demo_probe', [
            'id' => $probeId,
            'status' => 'ready',
        ]);
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'activated',
        ]);
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'disabled',
        ]);
    }

    public function test_failed_module_installation_rolls_back_schema_and_records_error_without_activation_event(): void
    {
        $this->artisan('migrate:fresh')->assertSuccessful();

        $failure = new \RuntimeException('Migration failed.');
        $this->app->instance(ModuleMigrator::class, new class($failure) implements ModuleMigrator
        {
            public function __construct(private readonly \RuntimeException $failure) {}

            public function install(DiscoveredModule $module): void
            {
                Schema::create('failed_install_probe', function ($table): void {
                    $table->id();
                });

                throw $this->failure;
            }
        });
        Event::fake([ModuleActivated::class]);

        try {
            $this->artisan('afree:modules:activate', ['module' => 'afree_demo']);
            $this->fail('The original migration exception should be rethrown.');
        } catch (\RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }

        $this->assertFalse(Schema::hasTable('failed_install_probe'));
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'error',
        ]);
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'installation_failed',
        ]);
        $history = DB::table('base_module_history')
            ->where('module_id', 'afree_demo')
            ->where('action', 'installation_failed')
            ->first();
        $this->assertSame([
            'phase' => 'installation',
            'exception' => \RuntimeException::class,
        ], json_decode($history->context, true, flags: JSON_THROW_ON_ERROR));
        Event::assertNotDispatched(ModuleActivated::class);
    }
}
