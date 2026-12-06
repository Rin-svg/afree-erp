<?php

declare(strict_types=1);

namespace Tests\Unit;

use Afree\Base\Notifications\LaravelNotificationSender;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Notifications\Notification;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

final class NotificationSenderTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_notifications_are_sent_through_laravels_dispatcher(): void
    {
        $recipient = new \stdClass;
        $notification = new class extends Notification
        {
            /** @return list<string> */
            public function via(object $notifiable): array
            {
                return [];
            }
        };
        /** @var Dispatcher&MockInterface $dispatcher */
        $dispatcher = Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('send')->once()->with($recipient, $notification);

        (new LaravelNotificationSender($dispatcher))->send($recipient, $notification);
    }
}
