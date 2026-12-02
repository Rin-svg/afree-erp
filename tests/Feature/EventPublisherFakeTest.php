<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Testing\EventPublisherFake;
use Afree\Demo\Contracts\Events\ProbeRecorded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Tests\TestCase;

final class EventPublisherFakeTest extends TestCase
{
    use RefreshDatabase;

    private EventPublisherFake $events;

    protected function setUp(): void
    {
        parent::setUp();

        $this->events = EventPublisherFake::install($this->app);
    }

    public function test_it_replaces_the_outbox_publisher(): void
    {
        $this->assertSame($this->events, $this->app->make(EventPublisher::class));

        $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('p1', 'PRB-00001'));

        $this->assertSame(0, DB::table('base_outbox')->count());
        $this->events->assertPublished(ProbeRecorded::class);
    }

    public function test_events_of_a_committed_transaction_are_recorded(): void
    {
        DB::transaction(function (): void {
            $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('p1', 'PRB-00001'));
            $this->events->assertNothingPublished();
        });

        $this->events->assertPublished(ProbeRecorded::class, static fn (ProbeRecorded $event): bool => $event->probeId === 'p1', times: 1);
    }

    public function test_events_of_a_rolled_back_transaction_are_discarded(): void
    {
        try {
            DB::transaction(function (): void {
                $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('p1', 'PRB-00001'));

                throw new RuntimeException('use case failed');
            });
        } catch (RuntimeException) {
        }

        $this->events->assertNotPublished(ProbeRecorded::class);
        $this->events->assertNothingPublished();
    }

    public function test_failed_expectations_are_reported_as_test_failures(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('was not published');

        $this->events->assertPublished(ProbeRecorded::class);
    }

    public function test_filters_and_counts_are_checked(): void
    {
        $publisher = $this->app->make(EventPublisher::class);
        $publisher->publish(new ProbeRecorded('p1', 'PRB-00001'));
        $publisher->publish(new ProbeRecorded('p2', 'PRB-00002'));

        $this->assertCount(2, $this->events->published(ProbeRecorded::class));
        $this->events->assertNotPublished(ProbeRecorded::class, static fn (ProbeRecorded $event): bool => $event->probeId === 'p3');

        $this->expectException(AssertionFailedError::class);
        $this->events->assertPublished(ProbeRecorded::class, times: 3);
    }
}
