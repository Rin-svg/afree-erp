<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Testing;

use Afree\Base\Contracts\Events\EventPublisher;
use Afree\Base\Contracts\Events\IntegrationEvent;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;

/**
 * Test double for module tests: records published events instead of
 * writing to the outbox, and keeps the outbox semantics that matter to a
 * use case: an event published inside a transaction is only recorded if
 * that transaction commits.
 *
 *     $events = EventPublisherFake::install($this->app);
 *     // ... run the use case ...
 *     $events->assertPublished(OrderConfirmed::class, fn (OrderConfirmed $e) => $e->orderId === $id);
 */
final class EventPublisherFake implements EventPublisher
{
    /** @var list<array{id: string, event: IntegrationEvent}> */
    private array $published = [];

    public function __construct(
        private readonly Connection $database,
    ) {}

    public static function install(Container $container): self
    {
        $fake = new self($container->make('db')->connection());
        $container->instance(EventPublisher::class, $fake);

        return $fake;
    }

    public function publish(IntegrationEvent $event): string
    {
        $id = (string) Str::uuid7();
        $record = function () use ($id, $event): void {
            $this->published[] = ['id' => $id, 'event' => $event];
        };

        if ($this->database->transactionLevel() > 0) {
            $this->database->afterCommit($record);
        } else {
            $record();
        }

        return $id;
    }

    /**
     * Committed events of the given class, optionally filtered.
     *
     * @template TEvent of IntegrationEvent
     *
     * @param  class-string<TEvent>  $eventClass
     * @param  (callable(TEvent): bool)|null  $filter
     * @return list<TEvent>
     */
    public function published(string $eventClass, ?callable $filter = null): array
    {
        $events = [];

        foreach ($this->published as $record) {
            $event = $record['event'];

            if ($event instanceof $eventClass && ($filter === null || $filter($event))) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * @template TEvent of IntegrationEvent
     *
     * @param  class-string<TEvent>  $eventClass
     * @param  (callable(TEvent): bool)|null  $filter
     */
    public function assertPublished(string $eventClass, ?callable $filter = null, ?int $times = null): void
    {
        $count = count($this->published($eventClass, $filter));

        if ($times === null) {
            Assert::assertGreaterThan(0, $count, "The expected [{$eventClass}] event was not published (or its transaction did not commit).");

            return;
        }

        Assert::assertSame($times, $count, "The [{$eventClass}] event was published {$count} time(s) instead of {$times}.");
    }

    /**
     * @template TEvent of IntegrationEvent
     *
     * @param  class-string<TEvent>  $eventClass
     * @param  (callable(TEvent): bool)|null  $filter
     */
    public function assertNotPublished(string $eventClass, ?callable $filter = null): void
    {
        Assert::assertSame([], $this->published($eventClass, $filter), "The unexpected [{$eventClass}] event was published.");
    }

    public function assertNothingPublished(): void
    {
        $names = array_map(static fn (array $record): string => $record['event']::class, $this->published);

        Assert::assertSame([], $names, 'Events were published: '.implode(', ', $names).'.');
    }
}
