<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\RoleManager;
use Afree\Base\Contracts\Navigation\MenuCatalog;
use Afree\Base\Events\Modules\ModuleActivated;
use Afree\Base\Identity\User;
use Afree\Base\Modules\DiscoveredModule;
use Afree\Base\Modules\Exceptions\DependencyException;
use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ModuleManager;
use Afree\Base\Modules\ModuleMigrator;
use Afree\Demo\Contracts\DemoStatus;
use Afree\Demo\DemoServiceProvider;
use Afree\Demo\Events\DemoProbePinged;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Fixtures\FixtureConsumerProvider;
use Tests\Fixtures\FixtureDependencyProvider;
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

    public function test_module_generator_creates_a_valid_discoverable_module(): void
    {
        $moduleId = 'afree_generated_fixture';
        $modulePath = base_path('modules/'.$moduleId);
        $this->assertDirectoryDoesNotExist($modulePath);

        try {
            $this->artisan('afree:modules:make', ['module' => $moduleId])
                ->expectsOutputToContain("Module [{$moduleId}] was created")
                ->assertSuccessful();

            $this->assertFileExists($modulePath.'/module.json');
            $this->assertFileExists($modulePath.'/composer.json');
            $this->assertFileExists($modulePath.'/src/GeneratedFixtureServiceProvider.php');
            $this->assertFileExists($modulePath.'/routes/api.php');
            $manifest = json_decode((string) file_get_contents($modulePath.'/module.json'), true, flags: JSON_THROW_ON_ERROR);
            $composer = json_decode((string) file_get_contents($modulePath.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('^1.0', $manifest['dependencies']['required']['afree_base']);
            $this->assertSame('^1.0', $composer['require']['afree/base']);

            $this->artisan('afree:modules:validate')
                ->expectsOutputToContain($moduleId)
                ->assertSuccessful();
        } finally {
            if (is_dir($modulePath)) {
                File::deleteDirectory($modulePath);
            }
        }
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
        $this->assertSame('active', $this->app->make(DemoStatus::class)->status());
        $this->getJson('/api/v1/demo/health')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'module' => 'afree_demo',
                    'status' => 'active',
                ],
            ]);
        $this->assertTrue(Route::has('demo.probes'));
        $this->assertSame([], $this->app->make(MenuCatalog::class)->items());

        $organizationId = $this->createOrganization();
        $user = User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Menu reader',
            'email' => 'menu-reader@example.com',
            'password' => 'a-long-passphrase',
        ]);
        $roles = $this->app->make(RoleManager::class);
        $role = $roles->createRole($organizationId, 'menu_reader', 'Menu reader', ['demo.probe.read']);
        $roles->assign($user, $role);
        $this->actingAs($user);
        $this->assertSame(
            'demo.probes',
            $this->app->make(MenuCatalog::class)->items()[0]->id,
        );

        $probeId = (string) Str::uuid();
        DB::table('demo_probe')->insert([
            'id' => $probeId,
            'organization_id' => (string) Str::uuid(),
            'status' => 'ready',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        event(new DemoProbePinged($probeId));
        $this->assertDatabaseHas('demo_probe', [
            'id' => $probeId,
            'status' => 'pinged',
        ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertSame([], $this->app->make(MenuCatalog::class)->items());
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'disabled',
        ]);
        $this->getJson('/api/v1/demo/health')->assertNotFound();
        $this->assertTrue(Schema::hasTable('demo_probe'));
        $this->assertDatabaseHas('demo_probe', [
            'id' => $probeId,
            'status' => 'pinged',
        ]);
        DB::table('demo_probe')->where('id', $probeId)->update(['status' => 'ready']);
        event(new DemoProbePinged($probeId));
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

    public function test_modules_can_be_installed_updated_and_activated_separately(): void
    {
        $this->artisan('afree:modules:install', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'installed',
        ]);
        $this->assertTrue(Schema::hasTable('demo_probe'));
        $installedAt = DB::table('base_modules')
            ->where('id', 'afree_demo')
            ->value('installed_at');

        $this->artisan('afree:modules:install', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->assertDatabaseCount('base_module_history', 1);

        $this->artisan('afree:modules:update', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'installed',
        ]);
        $this->assertDatabaseHas('base_module_history', [
            'module_id' => 'afree_demo',
            'action' => 'updated',
        ]);

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $activatedAt = DB::table('base_modules')
            ->where('id', 'afree_demo')
            ->value('activated_at');
        $this->artisan('afree:modules:update', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'active',
            'activated_at' => $activatedAt,
            'installed_at' => $installedAt,
        ]);

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->artisan('afree:modules:update', ['module' => 'afree_demo'])
            ->assertSuccessful();
        $this->assertDatabaseHas('base_modules', [
            'id' => 'afree_demo',
            'state' => 'disabled',
            'installed_at' => $installedAt,
        ]);
    }

    public function test_failed_module_installation_rolls_back_schema_and_records_error_without_activation_event(): void
    {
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

    public function test_activation_activates_required_dependencies_in_dependency_order(): void
    {
        $this->registerFixtureProviders();
        $modulesPath = base_path('modules');
        $dependencyPath = $modulesPath.DIRECTORY_SEPARATOR.'afree_fixture_dependency';
        $consumerPath = $modulesPath.DIRECTORY_SEPARATOR.'afree_fixture_consumer';
        $this->createFixtureModule(
            $dependencyPath,
            'afree_fixture_dependency',
            'Afree\\Fixture\\DependencyServiceProvider',
            'fixturedependency_',
        );
        $this->createFixtureModule(
            $consumerPath,
            'afree_fixture_consumer',
            'Afree\\Fixture\\ConsumerServiceProvider',
            'fixtureconsumer_',
            ['afree_fixture_dependency' => '^0.1.0'],
            [['command' => 'afree:modules:validate', 'frequency' => 'everyFiveMinutes']],
        );

        try {
            $this->artisan('afree:modules:activate', ['module' => 'afree_fixture_consumer'])
                ->assertSuccessful();

            $this->assertSame(
                ['afree_fixture_dependency', 'afree_fixture_consumer'],
                DB::table('base_module_history')
                    ->whereIn('module_id', ['afree_fixture_dependency', 'afree_fixture_consumer'])
                    ->where('action', 'activated')
                    ->orderBy('id')
                    ->pluck('module_id')
                    ->all(),
            );
            $this->assertDatabaseHas('base_modules', [
                'id' => 'afree_fixture_dependency',
                'state' => 'active',
            ]);
            $this->assertDatabaseHas('base_modules', [
                'id' => 'afree_fixture_consumer',
                'state' => 'active',
            ]);
            $this->app->register(FixtureConsumerProvider::class);
            $scheduled = collect($this->app->make(Schedule::class)->events())
                ->first(static fn ($event): bool => str_contains($event->command, 'afree:modules:validate'));
            $this->assertNotNull($scheduled);
            $this->assertSame('*/5 * * * *', $scheduled->expression);
            $this->assertTrue($scheduled->filtersPass($this->app));

            try {
                $this->app->make(ModuleManager::class)->deactivate('afree_fixture_dependency');
                $this->fail('A required active dependency must not be disabled.');
            } catch (DependencyException $exception) {
                $this->assertStringContainsString('cannot be disabled', $exception->getMessage());
            }
            $this->app->make(ModuleManager::class)->deactivate('afree_fixture_consumer');
            $this->assertFalse($scheduled->filtersPass($this->app));
        } finally {
            unlink($dependencyPath.DIRECTORY_SEPARATOR.'module.json');
            unlink($consumerPath.DIRECTORY_SEPARATOR.'module.json');
            rmdir($dependencyPath);
            rmdir($consumerPath);
        }
    }

    public function test_module_migrations_must_use_the_declared_table_prefix(): void
    {
        $this->registerFixtureProviders();
        $moduleId = 'afree_fixture_dependency';
        $modulePath = base_path('modules/'.$moduleId);
        $this->assertDirectoryDoesNotExist($modulePath);
        $this->createFixtureModule(
            $modulePath,
            $moduleId,
            'Afree\\Fixture\\DependencyServiceProvider',
            'fixturedependency_',
        );
        mkdir($modulePath.DIRECTORY_SEPARATOR.'migrations');

        $manifestPath = $modulePath.DIRECTORY_SEPARATOR.'module.json';
        $manifest = json_decode(
            (string) file_get_contents($manifestPath),
            flags: JSON_THROW_ON_ERROR,
        );
        $manifest->migrations = 'migrations';
        file_put_contents($manifestPath, json_encode($manifest, JSON_THROW_ON_ERROR));
        file_put_contents(
            $modulePath.DIRECTORY_SEPARATOR.'migrations'.DIRECTORY_SEPARATOR.'2026_12_03_000001_create_unprefixed_probe.php',
            <<<'PHP'
            <?php

            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;

            return new class extends Migration
            {
                public function up(): void
                {
                    Schema::create('unprefixed_probe', function (Blueprint $table): void {
                        $table->id();
                    });
                }

                public function down(): void
                {
                    Schema::dropIfExists('unprefixed_probe');
                }
            };
            PHP,
        );

        try {
            try {
                $this->app->make(ModuleManager::class)->activate($moduleId);
                $this->fail('Tables without the declared module prefix must be rejected.');
            } catch (ModuleStateException $exception) {
                $this->assertStringContainsString('without declared prefix', $exception->getMessage());
            }

            $this->assertFalse(Schema::hasTable('unprefixed_probe'));
            $this->assertDatabaseHas('base_modules', [
                'id' => $moduleId,
                'state' => 'error',
            ]);
        } finally {
            File::deleteDirectory($modulePath);
        }
    }

    private function registerFixtureProviders(): void
    {
        if (! class_exists('Afree\\Fixture\\DependencyServiceProvider', false)) {
            class_alias(FixtureDependencyProvider::class, 'Afree\\Fixture\\DependencyServiceProvider');
        }

        if (! class_exists('Afree\\Fixture\\ConsumerServiceProvider', false)) {
            class_alias(FixtureConsumerProvider::class, 'Afree\\Fixture\\ConsumerServiceProvider');
        }
    }

    private function createOrganization(): string
    {
        $id = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $id,
            'name' => 'Menu test '.substr($id, 0, 8),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    /**
     * @param  array<string, string>  $additionalDependencies
     * @param  list<array{command: string, frequency: string}>  $schedules
     */
    private function createFixtureModule(
        string $path,
        string $id,
        string $provider,
        string $tablePrefix,
        array $additionalDependencies = [],
        array $schedules = [],
    ): void {
        mkdir($path);
        file_put_contents($path.DIRECTORY_SEPARATOR.'module.json', json_encode([
            'id' => $id,
            'name' => $id,
            'version' => '0.1.0',
            'description' => 'Lifecycle dependency test fixture.',
            'namespace' => 'Afree\\Fixture',
            'provider' => $provider,
            'table_prefix' => $tablePrefix,
            'compatibility' => [
                'afree_erp' => '>=0.1.0 <1.0.0',
                'php' => '>=8.3',
            ],
            'dependencies' => [
                'required' => ['afree_base' => '^1.0', ...$additionalDependencies],
                'optional' => new \stdClass,
            ],
            'schedules' => $schedules,
        ], JSON_THROW_ON_ERROR));
    }
}
