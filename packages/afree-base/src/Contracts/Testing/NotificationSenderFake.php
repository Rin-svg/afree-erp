<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Notifications\NotificationSender;
use Illuminate\Contracts\Container\Container;
use Illuminate\Notifications\Notification;
use PHPUnit\Framework\Assert;

final class NotificationSenderFake implements NotificationSender
{
    /** @var list<array{recipient: object, notification: Notification}> */
    private array $sentNotifications = [];

    public static function install(Container $container): self
    {
        $fake = new self;
        $container->instance(NotificationSender::class, $fake);

        return $fake;
    }

    public function send(object $recipient, Notification $notification): void
    {
        $this->sentNotifications[] = [
            'recipient' => $recipient,
            'notification' => $notification,
        ];
    }

    /**
     * @return list<array{recipient: object, notification: Notification}>
     */
    public function sent(): array
    {
        return $this->sentNotifications;
    }

    /**
     * @param  class-string<Notification>  $notificationClass
     * @param  (callable(object, Notification): bool)|null  $filter
     */
    public function assertSent(string $notificationClass, ?callable $filter = null, ?int $times = null): void
    {
        $matches = array_filter(
            $this->sentNotifications,
            static fn (array $sent): bool => $sent['notification'] instanceof $notificationClass
                && ($filter === null || $filter($sent['recipient'], $sent['notification'])),
        );

        if ($times === null) {
            Assert::assertNotSame([], $matches, "Notification [{$notificationClass}] was not sent.");

            return;
        }

        Assert::assertCount($times, $matches, "Notification [{$notificationClass}] was sent an unexpected number of times.");
    }
}
