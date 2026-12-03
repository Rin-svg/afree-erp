<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Notifications;

use Illuminate\Notifications\Notification;

interface NotificationSender
{
    public function send(object $recipient, Notification $notification): void;
}
