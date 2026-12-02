<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Events\Outbox\OutboxRelay;
use Afree\Base\Events\Outbox\OutboxSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Fixtures\ProbeRecorded;
use Tests\TestCase;

final class OutboxRelayTest extends TestCase
{
    use RefreshDatabase;

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $this->organization = (string) Str::uuid();
        Schema::create('test_projection', function (Blueprint $table): void {
            $table->string('probe_id')->primary();
        });
    }

    public function test_messages_are_delivered_in_their_publisher_context_and_marked_published(): void
    {
        $messageId = $this->publish('probe-1', correlation: 'req-publisher1');
        $this->app->make(OrganizationContext::class)->set(null);
        $this->app->make(CorrelationContext::class)->use('relay-run-0001');

        $received = [];
        Event::listen('demo.probe_recorded.v1', function (EventEnvelope $envelope) use (&$received): void {
            $received[] = [
                $envelope,
                $this->app->make(OrganizationContext::class)->id(),
                $this->app->make(CorrelationContext::class)->current(),
            ];
        });

        $report = $this->relay()->relay();

        $this->assertSame(1, $report->published);
        $this->assertCount(1, $received);
        [$envelope, $organization, $correlation] = $received[0];
        $this->assertSame($messageId, $envelope->messageId);
        $this->assertSame(['probe_id' => 'probe-1', 'status' => 'ready'], $envelope->payload);
        $this->assertSame(1, $envelope->attempt);
        $this->assertSame($this->organization, $organization);
        $this->assertSame('req-publisher1', $correlation);

        $this->assertNull($this->app->make(OrganizationContext::class)->id(), 'The relay must restore the previous organization.');
        $this->assertSame('relay-run-0001', $this->app->make(CorrelationContext::class)->current());
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'published', 'attempts' => 1]);
        $this->assertSame(0, $this->relay()->relay()->total(), 'Published messages are not delivered twice.');
    }

    public function test_messages_without_listeners_are_published(): void
    {
        $messageId = $this->publish('probe-1');

        $this->assertSame(1, $this->relay()->relay()->published);
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'published']);
    }

    public function test_a_failing_listener_rolls_back_its_writes_and_is_retried_with_backoff(): void
    {
        $messageId = $this->publish('probe-1');
        $listener = new ListenerSwitch(failing: true);
        Event::listen('demo.probe_recorded.v1', static function (EventEnvelope $envelope) use ($listener): void {
            DB::table('test_projection')->insert(['probe_id' => $envelope->payload['probe_id']]);

            if ($listener->failing) {
                throw new RuntimeException('stock service unavailable');
            }
        });

        $report = $this->relay()->relay();

        $this->assertSame(1, $report->retried);
        $this->assertSame(0, DB::table('test_projection')->count(), 'Listener writes of a failed delivery are rolled back.');
        $row = DB::table('base_outbox')->where('id', $messageId)->sole();
        $this->assertSame('pending', $row->status);
        $this->assertSame(1, (int) $row->attempts);
        $this->assertStringContainsString('RuntimeException: stock service unavailable', (string) $row->last_error);

        $this->travel(29)->seconds();
        $this->assertSame(0, $this->relay()->relay()->total(), 'Not due before the 30 s backoff.');

        $this->travel(1)->seconds();
        $listener->failing = false;
        $this->assertSame(1, $this->relay()->relay()->published);
        $this->assertSame(1, DB::table('test_projection')->count());
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'published', 'attempts' => 2, 'last_error' => null]);
    }

    public function test_backoff_grows_exponentially_up_to_a_cap(): void
    {
        $settings = new OutboxSettings(backoffSeconds: 30, maxBackoffSeconds: 3600);

        $this->assertSame([30, 60, 120, 240, 3600], [
            $settings->backoffFor(1),
            $settings->backoffFor(2),
            $settings->backoffFor(3),
            $settings->backoffFor(4),
            $settings->backoffFor(50),
        ]);
    }

    public function test_messages_are_dead_lettered_after_max_attempts_and_can_be_replayed(): void
    {
        $messageId = $this->publish('probe-1');
        $listener = new ListenerSwitch(failing: true);
        Event::listen('demo.probe_recorded.v1', static function () use ($listener): void {
            if ($listener->failing) {
                throw new RuntimeException('still broken');
            }
        });
        $relay = $this->relay(new OutboxSettings(maxAttempts: 2, backoffSeconds: 10, maxBackoffSeconds: 10));

        $this->assertSame(1, $relay->relay()->retried);
        $this->travel(10)->seconds();
        $this->assertSame(1, $relay->relay()->deadLettered);
        $this->assertDatabaseHas('base_outbox', ['id' => $messageId, 'status' => 'failed', 'attempts' => 2]);

        $this->travel(1)->hour();
        $this->assertSame(0, $relay->relay()->total(), 'Dead letters are never retried automatically.');

        $listener->failing = false;
        $this->artisan('afree:outbox:replay', ['id' => $messageId])->assertSuccessful();
        $this->assertSame(1, $relay->relay()->published);
    }

    public function test_replay_requires_an_explicit_target(): void
    {
        $this->artisan('afree:outbox:replay')->assertExitCode(2);
    }

    public function test_claimed_messages_are_hidden_until_their_lease_expires(): void
    {
        $messageId = $this->publish('probe-1');
        // Simulates a relay that claimed the message and crashed.
        DB::table('base_outbox')->where('id', $messageId)->update(['available_at' => now()->addSeconds(300)]);

        $this->assertSame(0, $this->relay()->relay()->total());

        $this->travel(300)->seconds();
        $this->assertSame(1, $this->relay()->relay()->published);
    }

    public function test_batches_respect_the_limit_and_publication_order(): void
    {
        $first = $this->publish('probe-1');
        $this->travel(1)->seconds();
        $second = $this->publish('probe-2');
        $this->travel(1)->seconds();
        $this->publish('probe-3');

        $delivered = [];
        Event::listen('demo.probe_recorded.v1', static function (EventEnvelope $envelope) use (&$delivered): void {
            $delivered[] = $envelope->messageId;
        });

        $this->assertSame(2, $this->relay()->relay(2)->published);
        $this->assertSame([$first, $second], $delivered);
    }

    public function test_the_relay_command_reports_and_is_scheduled_every_minute(): void
    {
        $this->publish('probe-1');

        $this->artisan('afree:outbox:relay')
            ->expectsOutputToContain('1 published, 0 to retry, 0 dead-lettered.')
            ->assertSuccessful();

        $events = $this->app->make(Schedule::class)->events();
        $relay = array_values(array_filter(
            $events,
            static fn ($event): bool => str_contains((string) $event->command, 'afree:outbox:relay'),
        ));
        $this->assertCount(1, $relay);
        $this->assertSame('* * * * *', $relay[0]->expression);
    }

    private function publish(string $probeId, string $correlation = 'req-default01'): string
    {
        $organizations = $this->app->make(OrganizationContext::class);
        $this->app->make(CorrelationContext::class)->use($correlation);

        return $organizations->runAs(
            $this->organization,
            fn (): string => $this->app->make(EventPublisher::class)->publish(new ProbeRecorded($probeId, 'ready')),
        );
    }

    private function relay(?OutboxSettings $settings = null): OutboxRelay
    {
        if ($settings !== null) {
            $this->app->instance(OutboxSettings::class, $settings);
        }

        return $this->app->make(OutboxRelay::class);
    }
}

final class ListenerSwitch
{
    public function __construct(public bool $failing) {}
}
