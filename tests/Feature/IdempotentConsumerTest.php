<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\Idempotency;
use Afree\Base\Events\Outbox\OutboxRelay;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;
use Tests\Fixtures\ProbeRecorded;
use Tests\TestCase;

final class IdempotentConsumerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('test_stock_reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('probe_id');
        });
    }

    public function test_the_effect_runs_once_per_consumer_and_message(): void
    {
        $idempotency = $this->app->make(Idempotency::class);
        $runs = 0;
        $effect = static function () use (&$runs): void {
            $runs++;
        };

        $this->assertTrue($idempotency->once('inventory.reserve_stock', 'msg-1', $effect));
        $this->assertFalse($idempotency->once('inventory.reserve_stock', 'msg-1', $effect));
        $this->assertTrue($idempotency->once('reporting.sales_totals', 'msg-1', $effect));
        $this->assertTrue($idempotency->once('inventory.reserve_stock', 'msg-2', $effect));

        $this->assertSame(3, $runs);
    }

    public function test_a_failed_effect_is_not_marked_processed_and_runs_again(): void
    {
        $idempotency = $this->app->make(Idempotency::class);

        try {
            $idempotency->once('inventory.reserve_stock', 'msg-1', static function (): void {
                DB::table('test_stock_reservations')->insert(['probe_id' => 'p1']);

                throw new RuntimeException('deadlock');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, DB::table('base_inbox')->count());
        $this->assertSame(0, DB::table('test_stock_reservations')->count());

        $this->assertTrue($idempotency->once('inventory.reserve_stock', 'msg-1', static function (): void {
            DB::table('test_stock_reservations')->insert(['probe_id' => 'p1']);
        }));
        $this->assertSame(1, DB::table('test_stock_reservations')->count());
    }

    public function test_a_redelivered_outbox_message_is_applied_once(): void
    {
        $messageId = $this->app->make(EventPublisher::class)->publish(new ProbeRecorded('probe-1', 'ready'));
        Event::listen('demo.probe_recorded.v1', function (EventEnvelope $event): void {
            $this->app->make(Idempotency::class)->once(
                'inventory.reserve_stock',
                $event->messageId,
                static function () use ($event): void {
                    DB::table('test_stock_reservations')->insert(['probe_id' => $event->payload['probe_id']]);
                },
            );
        });
        $relay = $this->app->make(OutboxRelay::class);

        $relay->relay();
        // Simulates a redelivery: the relay crashed after the listener ran
        // but the message is delivered again.
        DB::table('base_outbox')->where('id', $messageId)->update(['status' => 'pending', 'available_at' => now()]);
        $relay->relay();

        $this->assertSame(1, DB::table('test_stock_reservations')->count());
    }

    public function test_consumer_names_and_message_ids_are_validated(): void
    {
        $idempotency = $this->app->make(Idempotency::class);

        try {
            $idempotency->once('Bad Name', 'msg-1', static fn () => null);
            $this->fail('Invalid consumer accepted.');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $idempotency->once('inventory.reserve_stock', '', static fn () => null);
    }
}
