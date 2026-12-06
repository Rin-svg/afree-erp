<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Demo\Application\RecordProbe;
use Afree\Demo\Contracts\Events\ProbeRecorded;
use Afree\Demo\DemoServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Completes the reference module's event demonstration: the local listener
 * test shows that an event reaches its listener, this one shows the other
 * half of the contract — the use case publishes through EventPublisher, and
 * EventPublisherFake only exposes the event once the transaction commits.
 */
final class DemoEventPublicationTest extends TestCase
{
    use RefreshDatabase;

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('afree:modules:activate', ['module' => 'afree_demo'])->assertSuccessful();
        $this->app->register(DemoServiceProvider::class);

        $this->organization = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $this->organization,
            'name' => 'Acme',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_the_reference_use_case_publishes_its_event_once_the_transaction_commits(): void
    {
        $events = EventPublisherFake::install($this->app);
        $organizations = $this->app->make(OrganizationContext::class);

        $probe = $organizations->runAs(
            $this->organization,
            fn () => $this->app->make(RecordProbe::class)('ready'),
        );

        // The use case returned: its transaction committed, so the event is
        // now visible through the contract, with the data written with it.
        $events->assertPublished(
            ProbeRecorded::class,
            static fn (ProbeRecorded $event): bool => $event->probeId === $probe->id
                && $event->number === 'PRB-00001',
            times: 1,
        );
        $this->assertDatabaseHas('demo_probe', [
            'id' => $probe->id,
            'number' => 'PRB-00001',
            'organization_id' => $this->organization,
        ]);

        // The fake replaced the outbox publisher: nothing was written to the
        // real outbox table, and no relay is needed to observe the event.
        $this->assertSame(0, DB::table('base_outbox')->count());
    }

    public function test_an_event_from_a_transaction_that_does_not_commit_is_discarded(): void
    {
        $events = EventPublisherFake::install($this->app);
        $organizations = $this->app->make(OrganizationContext::class);
        $recordProbe = $this->app->make(RecordProbe::class);

        try {
            $organizations->runAs($this->organization, fn () => DB::transaction(
                function () use ($recordProbe): void {
                    $recordProbe('ready');

                    // The caller decides the whole transaction is refused
                    // after the use case ran.
                    throw new RuntimeException('caller transaction failed');
                },
            ));
        } catch (RuntimeException) {
        }

        // Nothing survives the rollback: not the probe, not the number's
        // counter, not the event.
        $events->assertNothingPublished();
        $this->assertSame(0, DB::table('demo_probe')->count());
        $this->assertSame(0, DB::table('base_document_sequences')->count());
        $this->assertSame(0, DB::table('base_outbox')->count());
    }
}
