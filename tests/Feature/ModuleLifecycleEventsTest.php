<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Events\Modules\ModuleActivated;
use Afree\Base\Events\Modules\ModuleDisabled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

final class ModuleLifecycleEventsTest extends TestCase
{
    public function test_lifecycle_events_are_dispatched_after_the_registry_transaction_commits(): void
    {
        $this->artisan('migrate:fresh')->assertSuccessful();

        $activation = null;
        $activationState = null;
        $activationTransactionLevel = null;
        $activationCount = 0;

        Event::listen(ModuleActivated::class, function (ModuleActivated $event) use (
            &$activation,
            &$activationState,
            &$activationTransactionLevel,
            &$activationCount,
        ): void {
            $activation = $event;
            $activationState = DB::table('base_modules')->where('id', $event->moduleId)->value('state');
            $activationTransactionLevel = DB::transactionLevel();
            $activationCount++;
        });

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertInstanceOf(ModuleActivated::class, $activation);
        $this->assertSame('afree_demo', $activation->moduleId);
        $this->assertSame('0.1.0', $activation->version);
        $this->assertSame('active', $activationState);
        $this->assertSame(0, $activationTransactionLevel);

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->assertSame('active', $activationState);
        $this->assertSame(1, $activationCount);

        $deactivation = null;
        $deactivationState = null;
        $deactivationTransactionLevel = null;

        Event::listen(ModuleDisabled::class, function (ModuleDisabled $event) use (
            &$deactivation,
            &$deactivationState,
            &$deactivationTransactionLevel,
        ): void {
            $deactivation = $event;
            $deactivationState = DB::table('base_modules')->where('id', $event->moduleId)->value('state');
            $deactivationTransactionLevel = DB::transactionLevel();
        });

        $this->artisan('afree:modules:deactivate', ['module' => 'afree_demo'])->assertSuccessful();

        $this->assertInstanceOf(ModuleDisabled::class, $deactivation);
        $this->assertSame('afree_demo', $deactivation->moduleId);
        $this->assertSame('0.1.0', $deactivation->version);
        $this->assertSame('disabled', $deactivationState);
        $this->assertSame(0, $deactivationTransactionLevel);
    }

    public function test_activation_event_is_discarded_when_an_outer_transaction_rolls_back(): void
    {
        $this->artisan('migrate:fresh')->assertSuccessful();

        $events = [];
        Event::listen(ModuleActivated::class, function (ModuleActivated $event) use (&$events): void {
            $events[] = $event;
        });

        try {
            DB::transaction(function () use (&$events): void {
                $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
                $this->assertSame([], $events);

                throw new \RuntimeException('Force outer transaction rollback.');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Force outer transaction rollback.', $exception->getMessage());
        }

        $this->assertSame([], $events);
        $this->assertDatabaseMissing('base_modules', [
            'id' => 'afree_demo',
        ]);
    }
}
