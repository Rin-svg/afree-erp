<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Modules\Exceptions\InvalidManifestException;
use Afree\Base\Modules\Exceptions\ModuleStateException;
use Afree\Base\Modules\ManifestValidator;
use Afree\Base\Modules\ModuleDiscovery;
use Afree\Base\Modules\ModuleManager;
use Afree\Demo\Contracts\Events\ProbeRecorded;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ModuleEventSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = (string) Str::uuid();
    }

    public function test_listeners_declared_in_manifests_run_in_console_relays(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->publishProbe();
        $this->publishProbe();

        // Console process: module service providers are not booted here.
        $this->artisan('afree:outbox:relay')->expectsOutputToContain('2 published')->assertSuccessful();

        $this->assertSame(2, (int) DB::table('demo_probe_stats')->where('organization_id', $this->organization)->value('recorded'));
    }

    public function test_listeners_of_a_disabled_module_are_not_called(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();
        $messageId = $this->publishProbe();

        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(0, DB::table('demo_probe_stats')->count());
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'published']);
    }

    public function test_redelivered_messages_are_counted_once_by_the_idempotent_listener(): void
    {
        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $messageId = $this->publishProbe();
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $this->artisan('afree:outbox:relay')->assertSuccessful();

        $this->assertSame(1, (int) DB::table('demo_probe_stats')->value('recorded'));
    }

    public function test_activation_refuses_a_listener_that_does_not_exist(): void
    {
        $modules = $this->copyDemoModule(static function (object $manifest): void {
            $manifest->events->subscribes->{'demo.probe_recorded.v1'} = ['Afree\\Demo\\Listeners\\Missing'];
        });

        try {
            $this->expectException(ModuleStateException::class);
            $this->expectExceptionMessage('Listener [Afree\\Demo\\Listeners\\Missing]');
            $this->app->make(ModuleManager::class)->activate('afree_demo');
        } finally {
            (new Filesystem)->deleteDirectory($modules);
        }
    }

    public function test_listeners_must_live_in_the_module_namespace(): void
    {
        $modules = $this->copyDemoModule(static function (object $manifest): void {
            $manifest->events->subscribes->{'demo.probe_recorded.v1'} = ['Afree\\Sales\\Listeners\\Steal'];
        });

        try {
            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage('must belong to namespace [Afree\\Demo]');
            $this->app->make(ModuleDiscovery::class)->discover();
        } finally {
            (new Filesystem)->deleteDirectory($modules);
        }
    }

    public function test_modules_only_publish_events_named_after_themselves(): void
    {
        $modules = $this->copyDemoModule(static function (object $manifest): void {
            $manifest->events->publishes = ['sales.order_confirmed.v1'];
        });

        try {
            $this->expectException(InvalidManifestException::class);
            $this->expectExceptionMessage('must start with [demo.]');
            $this->app->make(ModuleDiscovery::class)->discover();
        } finally {
            (new Filesystem)->deleteDirectory($modules);
        }
    }

    private function publishProbe(): string
    {
        return $this->app->make(OrganizationContext::class)->runAs(
            $this->organization,
            fn (): string => $this->app->make(EventPublisher::class)->publish(
                new ProbeRecorded((string) Str::uuid(), 'PRB-00001'),
            ),
        );
    }

    /**
     * Copies the demo module to a temporary modules directory with a
     * modified manifest, and points discovery at it.
     *
     * @param  callable(object): void  $change
     */
    private function copyDemoModule(callable $change): string
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'afree-modules-'.bin2hex(random_bytes(6));
        $files = new Filesystem;
        $files->copyDirectory(base_path('modules/afree_demo'), $root.'/afree_demo');

        $manifest = json_decode((string) file_get_contents($root.'/afree_demo/module.json'), flags: JSON_THROW_ON_ERROR);
        $change($manifest);
        file_put_contents($root.'/afree_demo/module.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        $this->app->instance(ModuleDiscovery::class, new ModuleDiscovery($root, $this->app->make(ManifestValidator::class)));
        $this->app->forgetInstance(ModuleManager::class);

        return $root;
    }
}
