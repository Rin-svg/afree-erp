<?php

declare(strict_types=1);

namespace Afree\Base\Contracts\Events;

/**
 * Publishes integration events through the transactional outbox.
 *
 * Call it inside the use-case transaction: the event is stored with the
 * business data and is delivered only if that transaction commits. It is
 * never lost between the commit and the queue, because delivery reads the
 * outbox table rather than an in-memory list.
 */
interface EventPublisher
{
    /**
     * @return string the message id, also used by consumers for idempotency
     */
    public function publish(IntegrationEvent $event): string;
}
