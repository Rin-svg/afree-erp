<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class QueueMonitoringTest extends TestCase
{
    public function test_queue_monitor_events_are_logged_with_queue_size_context(): void
    {
        Log::shouldReceive('warning')
            ->once()
            ->with('queue.busy', [
                'connection' => 'redis',
                'queue' => 'default',
                'size' => 125,
            ]);

        Event::dispatch(new QueueBusy('redis', 'default', 125));
    }
}
