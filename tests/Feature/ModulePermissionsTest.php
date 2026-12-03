<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Authorization\PermissionCatalog;
use Afree\Base\Modules\ModuleManager;
use Afree\Base\Modules\ModuleManifest;
use Afree\Base\Modules\ModuleRegistry;
use Afree\Base\Modules\ModuleState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

final class ModulePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_activation_registers_the_permissions_declared_by_the_manifest(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertDatabaseHas('base_permissions', [
            'code' => 'demo.probe.read',
            'module_id' => 'afree_demo',
            'label' => "Consulter l'état du module de démonstration",
        ]);
    }

    public function test_sync_replaces_the_permission_set_of_a_module_only(): void
    {
        $catalog = $this->app->make(PermissionCatalog::class);
        $catalog->sync('afree_other', ['other.thing.read' => 'Other']);
        $catalog->sync('afree_demo', ['demo.probe.read' => 'Old label', 'demo.probe.delete' => 'Removed later']);

        $catalog->sync('afree_demo', ['demo.probe.read' => 'New label']);

        $this->assertSame(
            ['demo.probe.read' => 'New label', 'other.thing.read' => 'Other'],
            DB::table('base_permissions')->where('module_id', '!=', 'afree_base')
                ->orderBy('code')->pluck('label', 'code')->all(),
        );
        $this->assertSame('afree_demo', $catalog->moduleOf('demo.probe.read'));
        $this->assertNull($catalog->moduleOf('demo.probe.delete'));
    }

    public function test_permissions_are_rolled_back_when_installation_fails(): void
    {
        $registry = $this->app->make(ModuleRegistry::class);
        $this->app->instance(ModuleRegistry::class, new class($registry) implements ModuleRegistry
        {
            public function __construct(private readonly ModuleRegistry $inner) {}

            public function state(string $moduleId): ?ModuleState
            {
                return $this->inner->state($moduleId);
            }

            public function activeModuleIds(): array
            {
                return $this->inner->activeModuleIds();
            }

            public function recordDiscovered(ModuleManifest $manifest): void
            {
                $this->inner->recordDiscovered($manifest);
            }

            public function markInstalled(ModuleManifest $manifest): void
            {
                throw new RuntimeException('Registry write failed after permissions sync.');
            }

            public function markUpdated(ModuleManifest $manifest): void
            {
                $this->inner->markUpdated($manifest);
            }

            public function markActive(ModuleManifest $manifest): void
            {
                $this->inner->markActive($manifest);
            }

            public function markDisabled(ModuleManifest $manifest): void
            {
                $this->inner->markDisabled($manifest);
            }

            public function markError(ModuleManifest $manifest, string $exceptionClass): void
            {
                $this->inner->markError($manifest, $exceptionClass);
            }
        });
        $this->app->forgetInstance(ModuleManager::class);

        try {
            $this->artisan('afree:modules:activate', ['module' => 'afree_demo']);
            $this->fail('Activation should fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Registry write failed after permissions sync.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('base_permissions', ['code' => 'demo.probe.read']);
        $this->assertDatabaseHas('base_modules', ['id' => 'afree_demo', 'state' => 'error']);
    }
}
