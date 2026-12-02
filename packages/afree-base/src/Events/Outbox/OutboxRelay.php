<?php

declare(strict_types=1);

namespace Afree\Base\Events\Outbox;

use Afree\Base\Contracts\Events\EventEnvelope;
use Afree\Base\Contracts\Events\EventListener;
use Afree\Base\Contracts\Observability\CorrelationContext;
use Afree\Base\Contracts\Organizations\OrganizationContext;
use Afree\Base\Events\ModuleSubscriptions;
use DateTimeImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use stdClass;
use Throwable;
use UnexpectedValueException;

/**
 * Delivers outbox messages to their listeners.
 *
 * 1. Claim: a short transaction selects due messages with
 *    FOR UPDATE SKIP LOCKED and pushes their available_at forward by a lease,
 *    so concurrent relays never take the same message.
 * 2. Deliver: each message runs in its own transaction, in the organization
 *    and correlation context of its publisher, to the listeners declared in
 *    module.json by the modules active for this run (plus in-process
 *    Event::listen() listeners). Synchronous listener writes
 *    and the "published" mark commit together.
 * 3. Failure: the delivery transaction is rolled back, the attempt is
 *    recorded and the message becomes due again after an exponential
 *    backoff; after max_attempts it is dead-lettered (status "failed").
 *
 * A relay that crashes after claiming leaves its messages to be delivered
 * again once the lease expires: delivery is at least once.
 */
final class OutboxRelay
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly Dispatcher $events,
        private readonly OrganizationContext $organizations,
        private readonly CorrelationContext $correlation,
        private readonly OutboxSettings $settings,
        private readonly ModuleSubscriptions $subscriptions,
        private readonly Container $container,
    ) {}

    public function relay(?int $limit = null): RelayReport
    {
        $report = new RelayReport;
        $this->subscriptions->refresh();

        foreach ($this->claim($limit ?? $this->settings->batchSize) as $message) {
            $this->deliver($message, $report);
        }

        return $report;
    }

    /**
     * @return list<stdClass>
     */
    private function claim(int $limit): array
    {
        return $this->database->transaction(function () use ($limit): array {
            $now = Carbon::now();
            $messages = $this->database->table('base_outbox')
                ->where('status', OutboxStatus::Pending->value)
                ->where('available_at', '<=', $now)
                ->orderBy('available_at')
                ->orderBy('id')
                ->limit($limit)
                ->lock('for update skip locked')
                ->get()
                ->all();

            if ($messages !== []) {
                $this->database->table('base_outbox')
                    ->whereIn('id', array_map(static fn (stdClass $message): string => (string) $message->id, $messages))
                    ->update(['available_at' => $now->copy()->addSeconds($this->settings->leaseSeconds)]);
            }

            return array_values($messages);
        });
    }

    private function deliver(stdClass $message, RelayReport $report): void
    {
        $attempt = (int) $message->attempts + 1;
        $envelope = new EventEnvelope(
            messageId: (string) $message->id,
            name: (string) $message->event_name,
            version: (int) $message->event_version,
            organizationId: $message->organization_id === null ? null : (string) $message->organization_id,
            correlationId: $message->correlation_id === null ? null : (string) $message->correlation_id,
            occurredAt: new DateTimeImmutable((string) $message->occurred_at),
            payload: json_decode((string) $message->payload, true, 512, JSON_THROW_ON_ERROR),
            attempt: $attempt,
        );

        $previousOrganization = $this->organizations->id();
        $previousCorrelation = $this->correlation->current();

        try {
            $this->organizations->set($envelope->organizationId);
            $this->correlation->use($envelope->correlationId ?? $previousCorrelation);

            $this->database->transaction(function () use ($envelope, $attempt): void {
                $this->events->dispatch($envelope->key(), [$envelope]);

                foreach ($this->subscriptions->listenersFor($envelope->key()) as $class) {
                    $listener = $this->container->make($class);

                    if (! $listener instanceof EventListener) {
                        throw new UnexpectedValueException("Listener [{$class}] must implement ".EventListener::class.'.');
                    }

                    $listener->handle($envelope);
                }

                $this->database->table('base_outbox')->where('id', $envelope->messageId)->update([
                    'status' => OutboxStatus::Published->value,
                    'attempts' => $attempt,
                    'published_at' => Carbon::now(),
                    'last_error' => null,
                ]);
            });

            $report->published++;
        } catch (Throwable $exception) {
            $this->recordFailure($envelope->messageId, $attempt, $exception, $report);
        } finally {
            $this->organizations->set($previousOrganization);
            $this->correlation->use($previousCorrelation);
        }
    }

    private function recordFailure(string $messageId, int $attempt, Throwable $exception, RelayReport $report): void
    {
        $deadLetter = $attempt >= $this->settings->maxAttempts;
        $error = Str::limit($exception::class.': '.$exception->getMessage(), 2000, '');

        $this->database->table('base_outbox')->where('id', $messageId)->update([
            'status' => $deadLetter ? OutboxStatus::Failed->value : OutboxStatus::Pending->value,
            'attempts' => $attempt,
            'last_error' => $error,
            'available_at' => Carbon::now()->addSeconds($this->settings->backoffFor($attempt)),
        ]);

        if ($deadLetter) {
            $report->deadLettered++;
        } else {
            $report->retried++;
        }
    }
}
