<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\Fixtures\ProbeRecorded;
use Tests\TestCase;

final class OutboxPublisherTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_events_are_stored_with_their_delivery_context(): void
    {
        $organization = (string) Str::uuid();
        $this->app->make(OrganizationContext::class)->set($organization);
        $this->app->make(CorrelationContext::class)->use('req-abcdef123');

        $id = $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('probe-1', 'ready'));

        $row = DB::table('base_outbox')->sole();
        $this->assertSame($id, $row->id);
        $this->assertSame('demo.probe_recorded', $row->event_name);
        $this->assertSame(1, (int) $row->event_version);
        $this->assertSame($organization, $row->organization_id);
        $this->assertSame('req-abcdef123', $row->correlation_id);
        $this->assertSame('pending', $row->status);
        $this->assertSame(0, (int) $row->attempts);
        $this->assertSame(
            ['probe_id' => 'probe-1', 'status' => 'ready'],
            json_decode((string) $row->payload, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function test_events_of_a_rolled_back_transaction_are_never_delivered(): void
    {
        try {
            DB::transaction(function (): void {
                $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('probe-1', 'ready'));

                throw new RuntimeException('business rule failed after publishing');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, DB::table('base_outbox')->count());
    }

    public function test_events_of_a_committed_transaction_are_durable(): void
    {
        DB::transaction(function (): void {
            $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('probe-1', 'ready'));
            $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('probe-2', 'ready'));
        });

        $this->assertSame(2, DB::table('base_outbox')->where('status', 'pending')->count());
    }

    public function test_event_names_must_be_module_scoped_snake_case(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(EventPublisher::class)->publish(new class implements IntegrationEvent
        {
            public static function eventName(): string
            {
                return 'OrderConfirmed';
            }

            public static function eventVersion(): int
            {
                return 1;
            }

            public function payload(): array
            {
                return [];
            }
        });
    }

    public function test_event_versions_start_at_one(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(EventPublisher::class)->publish(new class implements IntegrationEvent
        {
            public static function eventName(): string
            {
                return 'demo.thing_happened';
            }

            public static function eventVersion(): int
            {
                return 0;
            }

            public function payload(): array
            {
                return [];
            }
        });
    }
}
