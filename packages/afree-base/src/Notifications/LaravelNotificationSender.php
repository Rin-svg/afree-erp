<?php

declare(strict_types=1);

namespace Afree\Base\Notifications;

use Afree\Base\Contracts\Notifications\NotificationSender;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Notifications\Notification;

final class LaravelNotificationSender implements NotificationSender
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    public function send(object $recipient, Notification $notification): void
    {
        $this->dispatcher->send($recipient, $notification);
    }
}
